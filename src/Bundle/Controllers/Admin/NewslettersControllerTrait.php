<?php

declare(strict_types=1);

namespace Marktic\Newsletter\Bundle\Controllers\Admin;

use Marktic\Newsletter\Base\Exceptions\NewsletterException;
use Marktic\Newsletter\Bundle\Controllers\Base\Behaviours\HasNewsletterOwnerTrait;
use Marktic\Newsletter\NewsletterDefinitions\BaseDefinition;
use Marktic\Newsletter\NewsletterDefinitions\DefinitionResolver;
use Marktic\Newsletter\NewsletterFilters\Actions\CreateNewsletterFilter;
use Marktic\Newsletter\NewsletterFilters\Actions\DeleteNewsletterFilter;
use Marktic\Newsletter\NewsletterFilters\Actions\FindFiltersForNewsletter;
use Marktic\Newsletter\NewsletterFilters\Actions\UpdateNewsletterFilter;
use Marktic\Newsletter\NewsletterOwners\Dto\NewsletterOwner;
use Marktic\Newsletter\Newsletters\Actions\Preview\RenderNewsletterPreview;
use Marktic\Newsletter\Utility\NewsletterModels;
use Marktic\Newsletter\Utility\PackageConfig;
use Nip\Controllers\Response\ResponsePayload;

/**
 * @method ResponsePayload payload()
 */
trait NewslettersControllerTrait
{
    use HasNewsletterOwnerTrait;

    private ?BaseDefinition $resolvedNewsletterDefinition = null;

    protected function generateModelName(): string
    {
        return get_class(NewsletterModels::newsletters());
    }

    protected function indexPrepareItems($items)
    {
        parent::indexPrepareItems($items);
        $items->loadRelation(NewsletterModels::newsletters()::RELATION_LIST);
    }

    protected function parseRequest()
    {
        parent::parseRequest();

        $this->getRequest()->setAttribute(NewsletterOwner::CONTROLLER_ATTRIBUTE, $this->getNewsletterOwner());
    }

    public function view()
    {
        $item = $this->getModelFromRequest();
        if (!$item) {
            $this->dispatchNotFoundResponse();
            return;
        }
        $this->payload()->set('item', $item);
        $this->payload()->set('newsletterDefinition', $this->newsletterDefinition($item));
        $this->payload()->set('previewContent', $this->newsletterDefinition($item)->renderContent());
        $this->payload()->set('filters', $this->findNewsletterFilters($item));
        $this->payload()->set('filterTypes', $this->newsletterFilterTypes($item));
        $this->payload()->set('urls', $this->newsletterViewUrls($item));
    }

    /**
     * Standalone preview page (opened in a new tab from the view page).
     */
    public function preview()
    {
        $item = $this->getModelFromRequest();
        if (!$item) {
            $this->dispatchNotFoundResponse();
            return;
        }
        $this->payload()->set('item', $item);
        $this->payload()->set('previewContent', $this->newsletterDefinition($item)->renderContent());
    }

    public function previewViewResponse($factory, $payload)
    {
        return $this->previewHtmlResponse($factory, $payload);
    }

    public function previewHtmlResponse($factory, $payload)
    {
        $item = $payload['item'] ?? null;
        if (!$item) {
            return $factory->make('Newsletter not found', 404, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        return $factory->make(
            RenderNewsletterPreview::for($item)
                ->withContent($payload['previewContent'] ?? null)
                ->render(),
            200,
            ['Content-Type' => 'text/html; charset=UTF-8', 'X-Frame-Options' => 'SAMEORIGIN']
        );
    }

    public function addFilter()
    {
        $item = $this->getModelFromRequest();
        if (!$item || !$this->getRequest()->isMethod('POST')) {
            $this->dispatchNotFoundResponse();
            return;
        }

        $post = $this->getRequest()->request;
        $this->runNewsletterViewAction(
            $item,
            fn() => CreateNewsletterFilter::for($item)
                ->withFilterTypes($this->newsletterFilterTypes($item))
                ->withType($post->get('type'))
                ->withValues($post->all()['values'] ?? null)
                ->execute(),
            'filters.messages.added'
        );
    }

    public function updateFilter()
    {
        $item = $this->getModelFromRequest();
        if (!$item || !$this->getRequest()->isMethod('POST')) {
            $this->dispatchNotFoundResponse();
            return;
        }

        $post = $this->getRequest()->request;
        $this->runNewsletterViewAction(
            $item,
            fn() => UpdateNewsletterFilter::for($item, $post->get('filter_id'))
                ->withFilterTypes($this->newsletterFilterTypes($item))
                ->withValues($post->all()['values'] ?? null)
                ->execute(),
            'filters.messages.updated'
        );
    }

    public function deleteFilter()
    {
        $item = $this->getModelFromRequest();
        if (!$item || !$this->getRequest()->isMethod('POST')) {
            $this->dispatchNotFoundResponse();
            return;
        }

        $filterId = $this->getRequest()->request->get('filter_id');
        $this->runNewsletterViewAction(
            $item,
            fn() => DeleteNewsletterFilter::for($item, $filterId)->execute(),
            'filters.messages.deleted'
        );
    }

    public function sendPreview()
    {
        $item = $this->getModelFromRequest();
        if (!$item || !$this->getRequest()->isMethod('POST')) {
            $this->dispatchNotFoundResponse();
            return;
        }

        $emails = $this->getRequest()->request->get('emails');
        $this->runNewsletterViewAction(
            $item,
            fn() => $this->newsletterDefinition($item)->sendPreview($emails),
            'preview_email.messages.sent'
        );
    }

    public function send()
    {
        $item = $this->getModelFromRequest();
        if (!$item || !$this->getRequest()->isMethod('POST')) {
            $this->dispatchNotFoundResponse();
            return;
        }

        $this->runNewsletterViewAction(
            $item,
            fn() => $this->newsletterDefinition($item)->send(),
            'send.messages.sent'
        );
    }

    protected function newsletterDefinition($item): BaseDefinition
    {
        if ($this->resolvedNewsletterDefinition === null
            || $this->resolvedNewsletterDefinition->getNewsletter() !== $item) {
            $this->resolvedNewsletterDefinition = DefinitionResolver::forNewsletter($item);
        }
        return $this->resolvedNewsletterDefinition;
    }

    protected function runNewsletterViewAction($item, callable $action, string $successMessage): void
    {
        $url = $this->newsletterViewUrls($item)['view'];
        try {
            $action();
        } catch (NewsletterException $exception) {
            $this->flashRedirect($exception->getMessage(), $url, 'error');
            return;
        }
        $this->flashRedirect(
            translator()->trans('mkt_newsletter-newsletters.' . $successMessage),
            $url
        );
    }

    protected function findNewsletterFilters($item): array
    {
        return FindFiltersForNewsletter::for($item)->fetch();
    }

    /**
     * Kept as a controller override hook; definitions provide the default.
     *
     * @return array<string, \Marktic\Newsletter\NewsletterFilters\FilterTypes\FilterTypeInterface>
     */
    protected function newsletterFilterTypes($item): array
    {
        return $this->newsletterDefinition($item)->getFilterTypes();
    }

    protected function newsletterViewUrls($item): array
    {
        $repository = NewsletterModels::newsletters();
        $params = ['id' => $item->getId()];
        return [
            'view' => $repository->compileURL('view', $params),
            'edit' => $repository->compileURL('edit', $params),
            'preview' => $repository->compileURL('preview', $params),
            'addFilter' => $repository->compileURL('addFilter', $params),
            'updateFilter' => $repository->compileURL('updateFilter', $params),
            'deleteFilter' => $repository->compileURL('deleteFilter', $params),
            'sendPreview' => $repository->compileURL('sendPreview', $params),
        ];
    }

    public function edit()
    {
        $item = $this->getModelFromRequest();
        if (!$item) {
            $this->dispatchNotFoundResponse();
            return;
        }

        if ($this->getRequest()->isMethod('POST')) {
            /* Accept either the generic field name ('editor_data') or the
               legacy GrapesJS-specific field name for backward compatibility. */
            $post = $this->getRequest()->request;
            $editorData = $post->get('editor_data') ?? $post->get('grapesjs_data');
            $content = $post->get('content');
            $name = $post->get('name');
            $subject = $post->get('subject');

            if ($name !== null) {
                $item->setName($name);
            }
            if ($subject !== null) {
                $item->setSubject($subject);
            }
            if ($editorData !== null) {
                $item->setEditorData($editorData);
            }
            if ($content !== null) {
                $item->setContent($content);
            }
            $item->save();

            if ($this->getRequest()->isXmlHttpRequest()) {
                $this->payload()->withFormat('json');
                $this->payload()->set('status', 'ok');
                return;
            }
        }

        $this->payload()->set('item', $item);
        $definition = $this->newsletterDefinition($item);
        $this->payload()->set('newsletterDefinition', $definition);
        $this->payload()->set('placeholders', $definition->getPlaceholders());
        $this->payload()->set('starterContent', $definition->getStarterContent());
        $this->payload()->set('urls', $this->newsletterViewUrls($item));
        $this->payload()->set('editorDriver', PackageConfig::editorDriver());
        $this->payload()->set('editorOptions', PackageConfig::editorOptions());
    }
}
