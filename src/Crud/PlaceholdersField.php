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
 
namespace Tobento\App\Notification\Crud;

use Psr\Container\ContainerInterface;
use Tobento\App\Crud\Action\ActionInterface;
use Tobento\App\Crud\Entity\EntityInterface;
use Tobento\App\Crud\Field\AbstractField;
use Tobento\App\Crud\Input\InputInterface;
use Tobento\App\Notification\NotificationTypesInterface;
use Tobento\Service\View\ViewInterface;

class PlaceholdersField extends AbstractField
{
    /**
     * @var callable|string
     */
    protected $content = '';
    
    /**
     * Create a new instance.
     *
     * @param string $name
     * @param null|string $label
     */
    final public function __construct(
        string $name,
        null|string $label = null,
    ) {
        $this->name = $name;
        $this->label = $label;
        $this->process('edit', [$this, 'processEditAction']);
        $this->indexable(false);
        $this->storable(false);
        $this->showable(false);
        $this->configure();
    }
    
    /**
     * Returns the label.
     *
     * @return string
     */
    public function label(): string
    {
        return (string)$this->label;
    }
    
    /**
     * Processes the store action.
     *
     * @param PlaceholdersField $field
     * @param ViewInterface $view
     * @param NotificationTypesInterface $types
     * @param ContainerInterface $container
     * @return void
     */
    public function processEditAction(
        PlaceholdersField $field,
        ViewInterface $view,
        NotificationTypesInterface $types,
        ContainerInterface $container,
    ): void {
        if (! $types->has($field->entity()->get('type', ''))) {
            return;
        }

        $type = $types->get($field->entity()->get('type', ''));
        
        $field->html($view->render(
            view: 'notification/crud/field/placeholders',
            data: [
                'field' => $field,
                'entity' => $field->entity(),
                'placeholders' => $type->configurePlaceholders()->active(container: $container),
            ],
        ));
    }
}