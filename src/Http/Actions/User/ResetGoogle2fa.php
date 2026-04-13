<?php

namespace Dcat\Admin\Http\Actions\User;

use Dcat\Admin\Grid\RowAction;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class ResetGoogle2fa extends RowAction
{
    protected $title;

    public function __construct($title = null)
    {
        parent::__construct($title);
        $this->title = $title ?: trans('admin.google_2fa_reset');
    }

    /**
     * @param  Request  $request
     * @return \Dcat\Admin\Actions\Response
     */
    public function handle(Request $request)
    {
        $userModel = config('admin.database.users_model');
        $user = $userModel::find($this->getKey());

        if (! $user) {
            return $this->response()->error(trans('admin.fail'));
        }

        $user->google2fa_secret = null;
        $user->google2fa_enabled = false;
        $user->save();

        return $this->response()
            ->success(trans('admin.google_2fa_reset_success'))
            ->refresh();
    }

    /**
     * @return array|string|void
     */
    public function confirm()
    {
        return [
            trans('admin.google_2fa_reset_confirm_title'),
            trans('admin.google_2fa_reset_confirm_content'),
        ];
    }
}
