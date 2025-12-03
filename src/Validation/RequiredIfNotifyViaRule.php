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

namespace Tobento\App\Notification\Validation;

use Tobento\Service\Autowire\Autowire;
use Tobento\Service\Validation\Rule\AutowireAware;
use Tobento\Service\Validation\Rule\HasAutowire;
use Tobento\Service\Validation\Rule\HasValidation;
use Tobento\Service\Validation\Rule\Passes;
use Tobento\Service\Validation\Rule\Rule;
use Tobento\Service\Validation\Rule\ValidationAware;
use Tobento\Service\Validation\ValidationInterface;

class RequiredIfNotifyViaRule extends Rule implements AutowireAware, ValidationAware
{
    use HasAutowire;
    use HasValidation;
    
    /**
     * @var Passes
     */
    protected Passes $passes;
    
    /**
     * The error messages.
     */
    public const MESSAGES = [
        'passes' => 'The :attribute is required.',
    ];
    
    /**
     * Create a new instance.
     *
     * @param string $channel
     * @param string $notifyViaInputName
     * @param null|string $errorMessage
     */
    final public function __construct(
        string $channel,
        string $notifyViaInputName = 'notify_via',
        null|string $errorMessage = null,
    ) {
        $this->passes = new Passes(
            passes: static function (
                null|string $value,
                ValidationInterface $validation,
            ) use ($channel, $notifyViaInputName) : bool {

                if ($value !== '') {
                    return true;
                }
                
                $viaValue = $validation->data()->get($notifyViaInputName);
                
                if (is_array($viaValue)) {
                    return !in_array($channel, $viaValue);
                }
                
                return true;
            },
            skipValidation: false,
            errorMessage: $errorMessage ?: static::MESSAGES['passes'],
        );
    }
    
    /**
     * Skips validation depending on value and rule method.
     * 
     * @param mixed $value The value to validate.
     * @param string $method
     * @return bool Returns true if skip validation, otherwise false.
     */
    public function skipValidation(mixed $value, string $method = 'passes'): bool
    {
        return $this->passes->skipValidation($value, $method);
    }
    
    /**
     * Determine if the validation rule passes.
     * 
     * @param mixed $value The value to validate.
     * @param array $parameters Any parameters used for the validation.
     * @return bool
     */
    public function passes(mixed $value, array $parameters = []): bool
    {
        return $this->passes->passes($value, $parameters);
    }
    
    /**
     * Returns the validation error messages.
     * 
     * @return array
     */
    public function messages(): array
    {
        return $this->passes->messages();
    }

    /**
     * Sets the autowire.
     * 
     * @param Autowire $autowire
     * @return static $this
     */
    public function setAutowire(Autowire $autowire): static
    {
        $this->passes->setAutowire($autowire);
        return $this;
    }
    
    /**
     * Sets the validation.
     * 
     * @param ValidationInterface $validation
     * @return static $this
     */
    public function setValidation(ValidationInterface $validation): static
    {
        $this->passes->setValidation($validation);
        return $this;
    }
}