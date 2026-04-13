<?php

namespace Dcat\Admin\Grid\Displayers;

use Dcat\Admin\Support\Helper;
use Illuminate\Support\Facades\Storage;

class Downloadable extends AbstractDisplayer
{
    public function display($server = '', $disk = null)
    {
        return collect(Helper::array($this->value))->filter()->map(function ($value) use ($server, $disk) {
            if (empty($value)) {
                return '';
            }

            if (url()->isValidUrl($value)) {
                $src = $value;
            } elseif ($server) {
                $src = rtrim($server, '/').'/'.ltrim($value, '/');
            } else {
                $src = Storage::disk($disk ?: config('admin.upload.disk'))->url($value);
            }

            $name = Helper::basename($value);

            $safeSrc = Helper::escapeHtml($src);
            $safeName = Helper::escapeHtml($name);

            return <<<HTML
<a href='{$safeSrc}' download="{$safeName}" target="_blank" rel="noopener noreferrer" class="text-muted">
    <i class="feather icon-download"></i> {$safeName}
</a>
HTML;
        })->implode('<br>');
    }
}
