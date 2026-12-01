# Laravel Authorization Policies

This Laravel 13 example uses a policy to let document owners view their records and edit drafts. Other users receive a 404. Owners receive a 403 when they try to edit a published document.

## Run the example tests

~~~sh
composer install
composer test
~~~

## Add this to an existing Laravel project

1. Use Laravel 13 on PHP 8.3+ with session authentication and your existing database driver. The policy needs no extra Composer package.
2. Use an existing `App\Models\Document` model or run `php artisan make:model Document -m`. In its migration, add a required `foreignId('user_id')->constrained()`, a `string('title')`, and a `timestamp('published_at')->nullable()`. Run `php artisan migrate`. Set `user_id` from the signed-in user in your document creation flow.
3. Copy `DocumentPolicy.php` to `app/Policies/DocumentPolicy.php` and change the namespace to `App\Policies`. In your existing `AppServiceProvider::boot()`, register the policy with `Gate::policy(\App\Models\Document::class, \App\Policies\DocumentPolicy::class)`. Import `Illuminate\Support\Facades\Gate`.
4. Add actions to your `app/Http/Controllers/DocumentController.php`. Import the `Document` model, `Illuminate\Http\Request`, and the `DB` and `Gate` facades. Lock the row while authorizing and saving the title change so publishing and editing cannot race.

   ~~~php
   public function show(Document $document)
   {
       Gate::authorize('view', $document);

       return response()->json($document->only(['id', 'title', 'published_at']));
   }

   public function update(Request $request, Document $document)
   {
       DB::transaction(function () use ($request, $document) {
           $current = Document::query()->lockForUpdate()->findOrFail($document->getKey());
           Gate::authorize('update', $current);
           $data = $request->validate(['title' => ['required', 'string', 'max:255']]);

           $current->title = $data['title'];
           $current->save();
       });

       return response()->noContent();
   }
   ~~~

5. Add authenticated routes in `routes/web.php`, with `App\Http\Controllers\DocumentController` imported. Use Laravel's CSRF token for the PATCH request.

   ~~~php
   Route::middleware('auth')->group(function () {
       Route::get('/documents/{document}', [DocumentController::class, 'show']);
       Route::patch('/documents/{document}', [DocumentController::class, 'update']);
   });
   ~~~

6. Adapt `DocumentPolicyTest.php` into `tests/Unit/DocumentPolicyTest.php` with the policy import updated. Run `php artisan test --filter=DocumentPolicyTest`. In the app, sign in as the owner and expect 200 for GET and 204 for editing a draft. Sign in as another user and expect 404. Publish the document and expect 403 for the owner's next edit.

[Laravel authorization documentation](https://laravel.com/docs/13.x/authorization)
