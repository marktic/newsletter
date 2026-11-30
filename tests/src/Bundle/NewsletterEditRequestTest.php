<?php

declare(strict_types=1);

namespace Marktic\Newsletter\Tests\Bundle;

use Marktic\Newsletter\Bundle\Controllers\Admin\NewslettersControllerTrait;
use Marktic\Newsletter\Newsletters\Models\NewsletterNewsletter;
use Mockery;
use Nip\Controllers\Response\ResponsePayload;
use Nip\Controllers\Traits\ErrorHandling;
use Nip\Request;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class NewsletterEditRequestTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_ajax_save_uses_framework_request_and_payload(): void
    {
        $item = Mockery::mock(NewsletterNewsletter::class)->makePartial();
        $item->shouldReceive('save')->once();
        $request = Request::create('/edit', 'POST', [
            'name' => 'Updated', 'editor_data' => '{}', 'content' => '<p>Updated</p>',
        ], [], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
        $controller = new NewsletterEditRequestController($item, $request);

        $controller->edit();

        self::assertSame('Updated', $item->getName());
        self::assertSame('{}', $item->getEditorData());
        self::assertSame('<p>Updated</p>', $item->getContent());
        self::assertSame('json', $controller->payload()->getFormat());
        self::assertSame('ok', $controller->payload()->data->get('status'));
    }

    public function test_legacy_editor_data_preserves_missing_fields(): void
    {
        $item = Mockery::mock(NewsletterNewsletter::class)->makePartial();
        $item->setName('Original');
        $item->shouldReceive('save')->once();
        $request = Request::create('/edit', 'POST', [
            'grapesjs_data' => '{"legacy":true}', 'content' => '',
        ], [], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
        $controller = new NewsletterEditRequestController($item, $request);

        $controller->edit();

        self::assertSame('Original', $item->getName());
        self::assertSame('{"legacy":true}', $item->getEditorData());
        self::assertSame('', $item->getContent());
    }

    public function test_missing_newsletter_returns_not_found(): void
    {
        $controller = new NewsletterEditRequestController(null, Request::create('/edit'));

        $this->expectException(NotFoundHttpException::class);
        $controller->edit();
    }
}

class NewsletterEditRequestController
{
    use NewslettersControllerTrait;
    use ErrorHandling;

    private ResponsePayload $response;

    public function __construct(private $item, private Request $request)
    {
        $this->response = new ResponsePayload();
    }

    protected function getModelFromRequest()
    {
        return $this->item;
    }

    protected function getRequest()
    {
        return $this->request;
    }

    protected function generateBillingOwnerDefault()
    {
        return null;
    }

    public function payload()
    {
        return $this->response;
    }
}