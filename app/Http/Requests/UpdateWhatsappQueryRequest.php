<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateWhatsappQueryRequest extends FormRequest
{
    public function authorize()
    {
        return \Illuminate\Support\Facades\Gate::allows('whstapp_subscriber_access');
    }

    public function rules()
    {
        return [
            'whstapp_subscriber_id' => [
                'required',
                'integer',
            ],
            'question' => [
                'string',
                'required',
            ],
            'answer' => [
                'string',
                'required',
            ],
        ];
    }
}
