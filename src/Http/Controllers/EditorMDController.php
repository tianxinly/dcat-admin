<?php

namespace Dcat\Admin\Http\Controllers;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class EditorMDController
{
    public function upload(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'editormd-image-file' => [
                'required',
                'file',
                'max:'.(int) (config('admin.upload.editor.max_size_kb') ?? 10240),
                'mimes:'.implode(',', (array) (config('admin.upload.editor.allowed_extensions') ?? ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'])),
            ],
            'dir' => ['nullable', 'string', 'max:200'],
        ]);

        if ($validator->fails()) {
            return ['success' => 0, 'message' => $validator->errors()->first()];
        }

        $file = $request->file('editormd-image-file');
        $dir = $this->buildUploadDir((string) $request->get('dir'));
        $disk = $this->disk();

        $newName = $this->generateNewName($file);

        $disk->putFileAs($dir, $file, $newName);

        return ['success' => 1, 'url' => $disk->url("{$dir}/$newName")];
    }

    protected function generateNewName(UploadedFile $file)
    {
        $extension = preg_replace('/[^A-Za-z0-9]+/', '', (string) $file->getClientOriginalExtension());
        $name = bin2hex(random_bytes(16));

        return $extension ? ($name.'.'.$extension) : $name;
    }

    /**
     * @return \Illuminate\Contracts\Filesystem\Filesystem|FilesystemAdapter
     */
    protected function disk()
    {
        return Storage::disk(config('admin.upload.disk'));
    }

    protected function buildUploadDir(string $dir): string
    {
        $dir = $this->sanitizeDir($dir);
        $base = trim((string) (config('admin.upload.directory.image') ?? 'images'), '/');

        return trim($dir ? ($base.'/'.$dir) : $base, '/');
    }

    protected function sanitizeDir(string $dir): string
    {
        $dir = trim(str_replace('\\', '/', $dir), '/');
        if ($dir === '') {
            return '';
        }

        $segments = array_filter(explode('/', $dir), function ($segment) {
            return $segment !== '' && $segment !== '.' && $segment !== '..';
        });

        $segments = array_map(function ($segment) {
            return preg_replace('/[^A-Za-z0-9_-]+/', '', $segment);
        }, $segments);

        $segments = array_values(array_filter($segments, fn ($v) => $v !== ''));

        return implode('/', $segments);
    }
}
