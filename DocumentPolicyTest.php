<?php

declare(strict_types=1);

use Illuminate\Auth\Access\Gate;
use Illuminate\Auth\GenericUser;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Model;
use LaravelExamples\AuthorizationPolicies\DocumentPolicy;
use PHPUnit\Framework\TestCase;

final class ExampleDocument extends Model
{
    protected $guarded = [];
}

final class DocumentPolicyTest extends TestCase
{
    public function test_owner_can_view_and_edit_a_draft(): void
    {
        $document = new ExampleDocument(['user_id' => '7', 'published_at' => null]);

        self::assertTrue($this->gate()->allows('view', $document));
        self::assertTrue($this->gate()->allows('update', $document));
    }

    public function test_a_document_owned_by_someone_else_is_hidden(): void
    {
        $document = new ExampleDocument(['user_id' => 42]);

        self::assertSame(404, $this->gate()->inspect('view', $document)->status());
        self::assertSame(404, $this->gate()->inspect('update', $document)->status());
    }

    public function test_a_published_document_is_read_only_even_for_the_owner(): void
    {
        $document = new ExampleDocument(['user_id' => 7, 'published_at' => '2026-01-01 00:00:00']);

        self::assertTrue($this->gate()->allows('view', $document));
        self::assertTrue($this->gate()->denies('update', $document));
    }

    private function gate(): Gate
    {
        $gate = new Gate(new Container(), static fn () => new GenericUser(['id' => 7]));
        $gate->policy(ExampleDocument::class, DocumentPolicy::class);

        return $gate;
    }
}
