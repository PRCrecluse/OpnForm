<?php

namespace App\Http\Requests;

use App\Service\Forms\ClientCollectionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateClientCollectionRequest extends FormRequest
{
    public function rules(): array
    {
        $remindersDisabled = Rule::prohibitedIf(!ClientCollectionService::emailRemindersAvailable());

        return [
            'request_id' => ['required', 'uuid'],
            'title' => ['required', 'string', 'max:120'],
            'recipient_email' => ['nullable', $remindersDisabled, 'required_with:due_at', 'email:filter', 'max:254'],
            'due_at' => ['nullable', $remindersDisabled, 'required_with:recipient_email', 'date', 'after:now'],
            'fields' => ['required', 'array', 'list', 'min:1', 'max:24'],
            'fields.*' => ['required', 'array:name,type,required,help'],
            'fields.*.name' => ['required', 'string', 'max:100', 'distinct:ignore_case'],
            'fields.*.type' => ['required', Rule::in(['text', 'paragraph', 'url', 'files'])],
            'fields.*.required' => ['required', 'boolean'],
            'fields.*.help' => ['nullable', 'string', 'max:240'],
        ];
    }

    public function messages(): array
    {
        return [
            'recipient_email.prohibited' => 'Deadline emails are unavailable on this installation.',
            'due_at.prohibited' => 'Deadline emails are unavailable on this installation.',
        ];
    }
}
