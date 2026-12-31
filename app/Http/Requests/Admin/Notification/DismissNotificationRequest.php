<?php

namespace App\Http\Requests\Admin\Notification;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class DismissNotificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Auth::guard('admin')->check();
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'in:order,refund,review,low_stock,failed_job'],
            'id' => ['required', 'integer', 'min:1'],
        ];
    }
}
