<?php

/**
 * TOBENTO
 *
 * @copyright   Tobias Strub, TOBENTO
 * @license     MIT License, see LICENSE file distributed with this source code.
 * @author      Tobias Strub
 * @link        https://www.tobento.ch
 */

declare(strict_types=1);
 
namespace Tobento\App\Notification\Feature;

use Psr\Clock\ClockInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Http\Message\ResponseInterface;
use Tobento\App\AppInterface;
use Tobento\App\Boot;
use Tobento\App\Http\Exception\ForbiddenException;
use Tobento\App\Migration\Boot\Migration;
use Tobento\App\Notification\Event;
use Tobento\App\Notification\Newsletter\SubscriberEntityInterface;
use Tobento\App\Notification\Newsletter\SubscriberRepositoryInterface;
use Tobento\App\Notification\Newsletter\TopicsInterface;
use Tobento\App\Notification\Notification\NewsletterChannelVerificationNotification;
use Tobento\App\Language\RouteLocalizerInterface;
use Tobento\App\RateLimiter\Middleware\RateLimitRequests;
use Tobento\App\RateLimiter\Symfony\Registry\SlidingWindow;
use Tobento\App\Spam\Middleware\ProtectAgainstSpam;
use Tobento\App\User\Authentication\AuthInterface;
use Tobento\App\Validation\Exception\ValidationException;
use Tobento\App\Validation\Http\ValidationRequest;
use Tobento\Service\Acl\AclInterface;
use Tobento\Service\Language\LanguagesInterface;
use Tobento\Service\Menu\MenusInterface;
use Tobento\Service\Notifier\NotifierInterface;
use Tobento\Service\Responser\ResponserInterface;
use Tobento\Service\Routing\RouteGroupInterface;
use Tobento\Service\Routing\RouterInterface;
use Tobento\Service\Uri\PreviousUriInterface;
use Tobento\Service\Validation\ValidatorInterface;
use Tobento\Service\Validation\ValidationInterface;
use Tobento\Service\Validation\Rule\Passes;
use function Tobento\App\Translation\trans;

class SubscribeNewsletter extends Boot
{
    public const INFO = [
        'boot' => [
            'Subscribe newsletter feature',
        ],
    ];

    public const BOOT = [
        \Tobento\App\Message\Boot\Message::class,
        
        // HTTP:
        \Tobento\App\Http\Boot\ErrorHandler::class,
        \Tobento\App\Http\Boot\Routing::class,
        \Tobento\App\Http\Boot\RequesterResponser::class,
        
        // I18n:
        \Tobento\App\Language\Boot\Language::class,
        \Tobento\App\Translation\Boot\Translation::class,
        
        // USER:
        \Tobento\App\User\Boot\User::class,
        
        // MISC:
        \Tobento\App\Event\Boot\Event::class,
        \Tobento\App\RateLimiter\Boot\RateLimiter::class,
        \Tobento\App\Spam\Boot\Spam::class,
        \Tobento\App\Spam\Boot\ValidationSpamRule::class,

        // VIEW:
        \Tobento\App\View\Boot\View::class,
        \Tobento\App\View\Boot\Form::class,
        \Tobento\App\View\Boot\Table::class,
        \Tobento\App\View\Boot\Messages::class,
    ];
    
    /**
     * Create a new instance.
     */
    public function __construct(
        protected string $view = 'newsletter/subscribe',
        protected null|string $menu = 'footer',
        protected string $menuLabel = 'Newsletter',
        protected null|string $menuParent = null,
        protected null|string $successMessage = 'Thank you for subscribing to our newsletter - we are excited to have you with us!',
        protected null|string $alreadySubscribedMessage = 'You have already subscribed to our newsletter.',
        protected string $successRedirectRoute = 'home',
        protected string $subscriberStatus = 'unconfirmed',
        protected bool $localizeRoute = false,
        protected array $supportedChannels = ['email', 'smartphone'],
        protected bool $channelVerification = false,
        protected int $channelVerificationUrlExpiresInDays = 5,
        protected string $subscriberStatusForVerifiedChannels = 'active',
        protected null|string $confirmSuccessMessage = 'Your newsletter subscription has been successfully confirmed.',
        protected null|string $confirmFailedMessage = 'Newsletter subscription confirmation failed.',
        protected bool $onlySubscribeStoreRoute = false,
        protected bool $withAcl = true,
    ) {
        if (empty($supportedChannels)) {
            throw new \InvalidArgumentException('At least one supported channel needs to be set.');
        }
        
        foreach ($supportedChannels as $channel) {
            if (!in_array($channel, ['email', 'smartphone'])) {
                throw new \InvalidArgumentException(sprintf('Unsupported channel %s, only email and smartphone is supported', $channel));
            }
        }
    }

    /**
     * Boot application services.
     *
     * @param AppInterface $app
     * @param Migration $migration
     * @return void
     */
    public function boot(AppInterface $app, Migration $migration): void
    {
        $migration->install(\Tobento\App\Notification\Migration\Newsletter::class);
        
        $acl = $app->get(AclInterface::class);
        $acl->rule('newsletter.subscribe')->description('User can subscribe to newsletter.');
        
        if ($this->withAcl === false) {
            $acl->addPermissions(['newsletter.subscribe']);
        }
        
        // Routes:
        $router = $app->get(RouterInterface::class);
        
        $route = $router->group('', function(RouteGroupInterface $route) {
            $uri = $this->localizeRoute ? '{?locale}/newsletter/subscribe' : 'newsletter/subscribe';
            
            if (!$this->onlySubscribeStoreRoute) {
                $route->get($uri, [$this, 'show'])->name('newsletter.subscribe');
            }
            
            $route->post($uri, [$this, 'store'])->name('newsletter.subscribe.store');
            
            if (!$this->onlySubscribeStoreRoute && $this->channelVerification) {
                $uri = $this->localizeRoute ? '{?locale}/newsletter/confirm/{id}/{channel}' : 'newsletter/confirm/{id}/{channel}';
                
                $route->get($uri, [$this, 'confirm'])->signed('newsletter.confirm');
            }
            
        })->middleware(...$this->configureMiddlewares($app));

        if ($this->localizeRoute) {
            $app->get(RouteLocalizerInterface::class)->localizeRoute($route);
        }
        
        $this->configureRoutes($router, $app);
        
        // Menus:
        if ($this->menu) {
            $app->on(MenusInterface::class, function(MenusInterface $menus) use ($router) {
                if (!$this->onlySubscribeStoreRoute) {
                    $menus->menu($this->menu)
                        ->link($router->url('newsletter.subscribe'), trans($this->menuLabel))
                        ->parent($this->menuParent)
                        ->id('newsletter.subscribe');                    
                }
            });
        }
    }
    
    /**
     * Display the user's registration form.
     *
     * @param TopicsInterface $topics
     * @param SubscriberRepositoryInterface $subscriberRepository
     * @param AuthInterface $auth
     * @param PreviousUriInterface $previousUri
     * @param ResponserInterface $responser
     * @return ResponseInterface
     */
    public function show(
        TopicsInterface $topics,
        SubscriberRepositoryInterface $subscriberRepository,
        AuthInterface $auth,
        PreviousUriInterface $previousUri,
        ResponserInterface $responser,
    ): ResponseInterface {
        // check if user has not already subscribed:
        if (
            $auth->hasAuthenticated()
            && $subscriberRepository->hasSubscribedUser($auth->getAuthenticated()->user())
        ) {
            if ($this->alreadySubscribedMessage) {
                $responser->messages()->add(level: 'info', message: $this->alreadySubscribedMessage);
            }
            
            return $responser->redirect((string)$previousUri);
        }
        
        return $responser->render(
            view: $this->view,
            data: [
                'supportedChannels' => $this->supportedChannels,
                'topics' => $this->configureTopics($topics),
            ]
        );
    }
    
    /**
     * Handle an incoming registration request.
     *
     * @param ValidationRequest $request
     * @param ResponserInterface $responser
     * @param AuthInterface $auth
     * @param TopicsInterface $topics
     * @param SubscriberRepositoryInterface $subscriberRepository
     * @param LanguagesInterface $languages
     * @param NotifierInterface $notifier
     * @param RouterInterface $router
     * @param null|EventDispatcherInterface $eventDispatcher
     * @return ResponseInterface
     */
    public function store(
        ValidationRequest $request,
        ResponserInterface $responser,
        AuthInterface $auth,
        TopicsInterface $topics,
        SubscriberRepositoryInterface $subscriberRepository,
        LanguagesInterface $languages,
        NotifierInterface $notifier,
        RouterInterface $router,
        null|EventDispatcherInterface $eventDispatcher = null,
    ): ResponseInterface {
        // request validation:
        $validation = $request->validate(
            rules: $this->validationRules($topics),
            throwExceptionOnFailure: false,
        );
        
        if (! $validation->isValid()) {            
            $exception = new ValidationException(
                validation: $validation,
                redirectUri: (string)$router->url('newsletter.subscribe'),
                // You may specify an error message flashed to the user.
                // message: 'You have some errors check out the fields for its error message',
            );

            $eventDispatcher?->dispatch(new Event\NewsletterSubscribeFailed(exception: $exception));
            
            throw $exception;
        }
        
        // status, locale and user_id assignment:
        $validation->valid()->set('status', $this->subscriberStatus);
        $validation->valid()->set('locale', $languages->current()->locale());
        
        if ($auth->hasAuthenticated()) {
            $user = $auth->getAuthenticated()->user();
            
            if (
                in_array('email', $this->supportedChannels) && $validation->valid()->get('email') === $user->email()
                || in_array('smartphone', $this->supportedChannels) && $validation->valid()->get('smartphone') === $user->smartphone()
            ) {
                $validation->valid()->set('user_id', $user->id());
            }
        }
        
        // create subscriber:
        $createdSubscriber = $subscriberRepository->create(
            attributes: $validation->valid()->all(),
        );

        // dispatch event:
        $eventDispatcher?->dispatch(new Event\NewsletterSubscribed(subscriber: $createdSubscriber));
        
        // handle channel verification:
        if ($this->channelVerification) {
            $this->sendChannelVerificationNotification(
                subscriber: $createdSubscriber,
                notifier: $notifier,
                router: $router,
            );
        }
        
        // create and return response:
        if ($this->successMessage) {
            $responser->messages()->add(level: 'success', message: $this->successMessage);
        }
        
        return $responser->redirect($router->url($this->configureSuccessRedirectRoute($createdSubscriber)));
    }
    
    /**
     * Confirms a subscriber channel.
     *
     * @param string $id The subscriber id
     * @param string $channel
     * @param SubscriberRepositoryInterface $subscriberRepository
     * @param RouterInterface $router
     * @param ResponserInterface $responser
     * @return ResponseInterface
     */
    public function confirm(
        string $id,
        string $channel,
        SubscriberRepositoryInterface $subscriberRepository,
        ClockInterface $clock,
        RouterInterface $router,
        ResponserInterface $responser,
    ): ResponseInterface {
        $subscriber = $subscriberRepository->findById(id: $id);

        if (is_null($subscriber) || !in_array($channel, $this->supportedChannels)) {
            throw new ForbiddenException(message: $this->confirmFailedMessage);
        }
        
        $verified = $subscriber->get('verified', []);
        
        $verified[$channel] = $clock->now()->format('Y-m-d H:i:s');

        // we set status only if all channels are verified.
        $status = $subscriber->get('status', 'unconfirmed');

        if (array_keys($verified) === $this->supportedChannels) {
            $status = $this->subscriberStatusForVerifiedChannels;
        }

        $subscriberRepository->updateById(id: $id, attributes: [
            'verified' => $verified,
            'status' => $status,
        ]);

        if ($this->confirmSuccessMessage) {
            $responser->messages()->add(
                level: 'success',
                message: $this->confirmSuccessMessage,
            );
        }

        return $responser->redirect($router->url($this->configureSuccessRedirectRoute($subscriber)));
    }

    /**
     * Configure the success redirect route.
     *
     * @param SubscriberEntityInterface $subscriber
     * @return string
     */
    protected function configureSuccessRedirectRoute(SubscriberEntityInterface $subscriber): string
    {
        return $this->successRedirectRoute;
    }
    
    /**
     * Configure topics.
     *
     * @param TopicsInterface $topics
     * @return TopicsInterface
     */
    protected function configureTopics(TopicsInterface $topics): TopicsInterface
    {
        return $topics;
    }
    
    /**
     * Send link notification.
     *
     * @param SubscriberEntityInterface $subscriber
     * @param NotifierInterface $notifier
     * @param RouterInterface $router
     * @return void
     */
    protected function sendChannelVerificationNotification(
        SubscriberEntityInterface $subscriber,
        NotifierInterface $notifier,
        RouterInterface $router,
    ): void {
        
        $notification = new NewsletterChannelVerificationNotification(
            subscriber: $subscriber,
            urlExpiresInMinutes: $this->channelVerificationUrlExpiresInDays,
        );

        // Send the notification to the recipient:
        $notifier->send($notification, $subscriber);
    }
    
    /**
     * Configure middlewares for the route(s).
     *
     * @param AppInterface $app
     * @return array
     * @psalm-suppress PossiblyUnusedParam
     */
    protected function configureMiddlewares(AppInterface $app): array
    {
        return [
            [
                \Tobento\App\User\Middleware\VerifyRoutePermission::class,
                'permissions' => [
                    // 'route.name' => 'permission'
                    'newsletter.subscribe' => 'newsletter.subscribe',
                    'newsletter.subscribe.store' => 'newsletter.subscribe',
                    'newsletter.confirm' => 'newsletter.subscribe',
                ],
            ],
        ];
    }
    
    /**
     * Configure routes
     *
     * @param RouterInterface $router
     * @param AppInterface $app
     * @return void
     * @psalm-suppress PossiblyUnusedParam
     */
    protected function configureRoutes(RouterInterface $router, AppInterface $app): void
    {
        $router->getRoute(name: 'newsletter.subscribe.store')->middleware([
            RateLimitRequests::class,
            'registry' => new SlidingWindow(limit: 6, interval: '5 Minutes', id: 'newsletter.subscribe'),
            'redirectRoute' => 'newsletter.subscribe',
            'message' => 'Too many attempts. Please retry after :seconds seconds.',
            //'messageLevel' => 'error',
        ], [
            ProtectAgainstSpam::class,
            'detector' => 'newsletter.subscribe',
        ]);
    }
    
    /**
     * Returns the validation rules.
     *
     * @param TopicsInterface $topics
     * @return array
     */
    protected function validationRules(TopicsInterface $topics): array
    {
        $rules = [
            'salutation' => 'in:ms:mr',
            'firstname' => 'string|htmlclean|minLen:2|maxLen:150',
            'lastname' => 'string|htmlclean|minLen:2|maxLen:150',
        ];
        
        if (in_array('email', $this->supportedChannels)) {
            $rules['email'] = [
                in_array('smartphone', $this->supportedChannels) ? 'required_without:smartphone' : 'required',
                'email',
                'maxLen:150',
                new Passes(
                    passes: function(string $value, SubscriberRepositoryInterface $repo): bool {
                        return is_null($repo->findByIdentity(email: $value)) ? true : false;
                    },
                    errorMessage: 'This E-Mail address is already on our list.',
                ),
            ];
        }
        
        if (in_array('smartphone', $this->supportedChannels)) {
            $rules['smartphone'] = [
                in_array('email', $this->supportedChannels) ? 'required_without:email' : 'required',
                'digit',
                'minLen:8',
                'maxLen:20',
                new Passes(
                    passes: function(string $value, SubscriberRepositoryInterface $repo): bool {
                        return is_null($repo->findByIdentity(smartphone: $value)) ? true : false;
                    },
                    errorMessage: 'This smartphone number is already on our list.',
                ),
            ];
        }
        
        $topics = $this->configureTopics($topics);
        
        if ($topics->count() > 0) {
            $rules['topics'] = 'eachIn:'.implode(':', $topics->names());
        }
        
        return $rules;
    }
}