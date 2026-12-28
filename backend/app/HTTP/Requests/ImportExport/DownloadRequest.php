<?php

namespace BitApps\Crm\HTTP\Requests\ImportExport;

use BitApps\Crm\Deps\BitApps\WPKit\Http\Request\Request;
use BitApps\Crm\src\Capability;

class DownloadRequest extends Request
{
    public function authorize()
    {
        // The file holds the module's records, so it also needs that module's export right.
        return Capability::check('bit_crm_setting_data_management')
            && \in_array($this->module, ['lead', 'contact', 'company', 'deal', 'product'], true)
            && Capability::check("bit_crm_{$this->module}_export");
    }

    public function rules()
    {
        return [
            'id'     => ['required', 'integer'],
            'module' => ['required', 'string', 'sanitize:text'],
        ];
    }
}
