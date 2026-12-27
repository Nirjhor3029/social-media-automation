<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MassDestroyWhatsappQueryRequest extends FormRequest
{
    public function authorize()
    {
        return \Illuminate\Support\Facades\Gate::allows('whstapp_subscriber_access');
    }

    public function rules()
    {
        return [
            'ids' => 'required|array',
            'ids.*' => 'exists:whatsapp_queries,id',
        ];
    }
}
