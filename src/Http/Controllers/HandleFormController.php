<?php

namespace Dcat\Admin\Http\Controllers;

use Dcat\Admin\Exception\AdminException;
use Dcat\Admin\Form\Field\Embeds;
use Dcat\Admin\Form\Field\File;
use Dcat\Admin\Form\Field\HasMany;
use Dcat\Admin\Http\JsonResponse;
use Dcat\Admin\Support\ApiClassGuard;
use Dcat\Admin\Support\ClassResolver;
use Dcat\Admin\Traits\HasUploadedFile;
use Dcat\Admin\Widgets\Form;
use Illuminate\Http\Request;

class HandleFormController
{
    use HasUploadedFile;

    public function handle(Request $request)
    {
        $form = $this->resolveForm($request);

        if (! $form->passesAuthorization()) {
            return $form->failedAuthorization();
        }

        $form->form();

        if ($errors = $form->validate($request)) {
            return $form->validationErrorsResponse($errors);
        }

        $input = $form->sanitize($request->all());

        return $this->sendResponse($form->handle($input));
    }

    public function uploadFile(Request $request)
    {
        $form = $this->resolveForm($request);

        if (! $form->passesAuthorization()) {
            return $form->failedAuthorization();
        }

        $form->form();

        $field = $this->getField($request, $form);
        if (! $field instanceof File) {
            throw new AdminException('Invalid upload field.');
        }

        return $field->upload($this->file());
    }

    /**
     * @param  Request  $request
     * @param $form
     * @return File
     */
    protected function getField(Request $request, $form)
    {
        $column = $this->uploader()->upload_column ?: $request->get('_column');

        if (! $relation = $request->get('_relation')) {
            return $form->field($column);
        }

        $relation = is_array($relation) ? current($relation) : $relation;

        $relationField = $form->field($relation);

        if (! $relationField) {
            return;
        }

        if ($relationField instanceof HasMany) {
            return $relationField->buildNestedForm()->field($column);
        }
        if ($relationField instanceof Embeds) {
            return $relationField->field($column);
        }
    }

    public function destroyFile(Request $request)
    {
        $form = $this->resolveForm($request);

        if (! $form->passesAuthorization()) {
            return $form->failedAuthorization();
        }

        $form->form();

        $field = $this->getField($request, $form);
        if (! $field instanceof File) {
            throw new AdminException('Invalid upload field.');
        }

        $key = (string) $request->get('key');
        $key = $this->normalizeStoragePath($field, $key);

        $field->deleteFile($key);

        return $this->responseDeleted();
    }

    protected function normalizeStoragePath(File $field, string $key): string
    {
        $key = trim($key);

        if ($key === '' || strpos($key, "\0") !== false) {
            throw new AdminException('Invalid delete key.');
        }

        // If a full URL is provided, it must belong to the current storage url prefix.
        if (url()->isValidUrl($key)) {
            $prefix = rtrim((string) $field->getStorage()->url(''), '/');

            if ($prefix === '' || ! str_starts_with($key, $prefix)) {
                throw new AdminException('Invalid delete key.');
            }

            $key = ltrim(substr($key, strlen($prefix)), '/');
        }

        $key = ltrim(str_replace('\\', '/', $key), '/');

        if ($key === '' || str_contains($key, '../') || $key === '..' || str_contains($key, '/..')) {
            throw new AdminException('Invalid delete key.');
        }

        // Must be within the field directory to prevent deleting arbitrary files on the disk.
        $directory = trim((string) $field->getDirectory(), '/');
        if ($directory !== '' && ! str_starts_with($key, $directory.'/')) {
            throw new AdminException('Invalid delete key.');
        }

        return $key;
    }

    /**
     * @param  Request  $request
     * @return Form
     *
     * @throws AdminException
     */
    protected function resolveForm(Request $request)
    {
        if (! $request->has(Form::REQUEST_NAME)) {
            throw new AdminException('Invalid form request.');
        }

        try {
            $formClass = ClassResolver::normalize((string) $request->get(Form::REQUEST_NAME), false);
            ApiClassGuard::assertAllowed($formClass);
        } catch (\InvalidArgumentException $e) {
            throw new AdminException('Invalid form request.');
        }

        if (! class_exists($formClass)) {
            throw new AdminException("Form [{$formClass}] does not exist.");
        }

        if (! is_subclass_of($formClass, Form::class)) {
            throw new AdminException("Form [{$formClass}] is invalid.");
        }

        $reflection = new \ReflectionClass($formClass);
        if (! $reflection->isInstantiable()) {
            throw new AdminException("Form [{$formClass}] is not instantiable.");
        }

        /** @var Form $form */
        $form = app($formClass);

        if (! method_exists($form, 'handle')) {
            throw new AdminException("Form method {$formClass}::handle() does not exist.");
        }

        return $form;
    }

    protected function sendResponse($response)
    {
        if ($response instanceof JsonResponse) {
            return $response->send();
        }

        return $response;
    }
}
