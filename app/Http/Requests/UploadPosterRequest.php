<?php

namespace App\Http\Requests;

use Illuminate\Support\Facades\Gate;

class UploadPosterRequest extends BaseMediaRequest
{
    public function authorize(): bool
    {
        // authorize() melempar 403 beserta pesan dari MediaPolicy bila bukan pemilik.
        Gate::authorize('update', $this->route('media'));

        return true;
    }

    public function rules(): array
    {
        return [
            'poster' => $this->posterRules(required: true),
        ];
    }
}
