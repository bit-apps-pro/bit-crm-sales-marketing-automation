<?php

namespace BitApps\Crm\HTTP\Requests\Attachment;

use BitApps\Crm\Deps\BitApps\WPKit\Http\Request\Request;
use BitApps\Crm\Rules\ValidModuleRule;
use BitApps\Crm\src\Capability;

class StoreRequest extends Request
{
    public function authorize()
    {
        // Attachments are picked from the media library, which needs upload_files.
        if (!empty($this->attachments) && !Capability::check('upload_files')) {
            return false;
        }

        return Capability::check('bit_crm_attachment_create');
    }

    public function rules()
    {
        return [
            'attachments.*.media_id'           => ['required', 'integer'],
            'attachments.*.media_url'          => ['required', 'string', 'sanitize:text'],
            'attachments.*.file_name'          => ['required', 'string', 'sanitize:text'],
            'attachments.*.mime'               => ['required', 'string', 'sanitize:text'],
            'attachments.*.file_size_in_bytes' => ['required', 'integer'],
            'entity_id'                        => ['required', 'integer'],
            'module'                           => ['required', 'string', 'sanitize:text', new ValidModuleRule()],
            'is_shared'                        => ['nullable', 'boolean'],
        ];
    }
}
