<?php

namespace BitApps\Crm\Constants;

/**
 * Central registry of WordPress filter hook names used across Bit CRM.
 *
 * Every constant is the string name of a hook fired with `apply_filters()` in
 * the free plugin. The free plugin defines these extension points and ships
 * working defaults; the pro plugin (and third-party code) may hook in to
 * extend behavior.
 *
 * Each constant's docblock states the hook signature as:
 *   apply_filters(<filtered value>, <extra args…>): <return type>
 * The first argument is always the value being filtered (and returned).
 */
class HookKeys
{
    /**
     * Filters the CRM admin sidebar menu items before they are rendered.
     *
     * apply_filters(array $menu): array
     */
    public const SIDEBAR_MENU = 'bit_crm_sidebar_menu';

    /**
     * Filters the list of registered CRM modules (lead, contact, company, deal).
     * The pro plugin appends its own modules (e.g. product) through this hook.
     *
     * apply_filters(array $modules): array
     */
    public const REGISTERED_MODULES = 'bit_crm_registered_modules';

    /**
     * Filters the module => view-capability map used to authorize read access
     * to a module's records. The pro plugin appends its own modules (e.g.
     * product => bit_crm_product_view) through this hook.
     *
     * A module absent from this map carries no record-level view capability.
     * Callers must decide what that means for them -- see
     * ModuleService::moduleViewCapability().
     *
     * apply_filters(array $moduleViewCapabilities): array
     */
    public const MODULE_VIEW_CAPABILITIES = 'bit_crm_module_view_capabilities';

    /**
     * Resolves the Model instance for a given module name.
     *
     * apply_filters(Model|false $instance, string $module): Model|false
     */
    public const MODULE_MODEL_INSTANCE = 'bit_crm_module_model_instance';

    /**
     * Resolves the entity service class name for a given module.
     *
     * apply_filters(?string $serviceClass, string $module): ?string
     */
    public const ENTITY_SERVICE_CLASS = 'bit_crm_entity_service_class';

    /**
     * Filters the extra admin capabilities granted beyond the built-in set.
     *
     * apply_filters(array $capabilities): array
     */
    public const ADMIN_CAPABILITIES = 'bit_crm_admin_capabilities';

    /**
     * Filters the additional user roles recognized by the CRM.
     *
     * apply_filters(array $roles): array
     */
    public const ADDITIONAL_ROLES = 'bit_crm_additional_roles';

    /**
     * Filters the selectable capability options shown in the role/permission UI.
     *
     * apply_filters(array $options): array
     */
    public const CAPABILITY_OPTIONS = 'bit_crm_capability_options';

    /**
     * Filters setting keys that may be upserted, grouped by required capability.
     *
     * apply_filters(array $settingKeysByCapability): array
     */
    public const SETTING_KEYS_BY_CAPABILITY = 'bit_crm_setting_keys_by_capability';

    /**
     * Filters the list of currencies stored/enabled for the CRM.
     *
     * apply_filters(array $currencies): array
     */
    public const STORED_CURRENCIES = 'bit_crm_stored_currencies';

    /**
     * Filters the static (built-in) stored currencies list.
     *
     * apply_filters(array $currencies): array
     */
    public const STATIC_STORED_CURRENCIES = 'bit_crm_static_stored_currencies';

    /**
     * Resolves a single stored currency's data by its currency code.
     *
     * apply_filters(?array $currency, string $currencyCode): ?array
     */
    public const STORED_CURRENCY = 'bit_crm_stored_currency';

    /**
     * Filters the currency options list used in dropdowns/settings.
     *
     * apply_filters(array $options): array
     */
    public const CURRENCY_OPTIONS = 'bit_crm_currency_options';

    /**
     * Filters the non-home currency data set (currency codes, exchange rates).
     *
     * apply_filters(array $currencies): array
     */
    public const OTHER_CURRENCIES_DATA = 'bit_crm_other_currencies_data';

    // -------------------------------------------------------------------------
    // Custom Fields — extension points implemented by the pro plugin.
    //
    // In the free plugin these hooks have no listeners, so each returns its
    // first argument unchanged (a no-op). The pro plugin registers handlers
    // that read and write the custom_fields / custom_field_values tables.
    // -------------------------------------------------------------------------

    /**
     * Extends an entity's field-definition list with its custom fields.
     * Fired by each module service's fields() method.
     *
     * apply_filters(array $systemFields, string $module): array
     */
    public const FORMAT_CUSTOM_FIELDS = 'bit_crm_format_custom_fields';

    /**
     * Merges an entity's stored custom field values into its data array.
     * Fired by show() (with $includeDateMeta = true) and findById() (false).
     * When $includeDateMeta is true, a `date` custom field is returned as
     * ['field_type' => 'date', 'field_value' => …] so the UI can detect it;
     * otherwise the plain value is returned.
     *
     * apply_filters(array $data, string $module, int $id, bool $includeDateMeta): array
     */
    public const MERGE_CUSTOM_FIELDS = 'bit_crm_merge_custom_fields';

    /**
     * Returns an entity's stored custom field values keyed by field key,
     * each entry as ['field_id' => custom field id, 'field_value' => decoded
     * value, 'field_key' => key]. Used to enrich the bit_crm/*_created and
     * bit_crm/*_updated hook payloads.
     *
     * apply_filters(array $values, string $module, int $entityId): array
     */
    public const GET_CUSTOM_FIELDS_VALUES = 'bit_crm_get_custom_fields_values';

    /**
     * Persists custom field values after a new entity is created.
     *
     * do_action(string $module, int $entityId, array $customFieldsValues)
     */
    public const STORE_CUSTOM_FIELDS_VALUES = 'bit_crm_store_custom_fields_values';

    /**
     * Persists custom field values after an existing entity is updated.
     *
     * do_action(string $module, int $entityId, array $customFieldsValues)
     */
    public const UPDATE_CUSTOM_FIELDS_VALUES = 'bit_crm_update_custom_fields_values';

    /**
     * Stores custom field values for a batch of CSV-imported entities.
     * Each row in $rows carries a `reference_uuid` matching an entry in
     * $entityIds, used to correlate a CSV row with its inserted entity.
     *
     * do_action(string $module, array $entityIds, array $rows, array $customMap)
     */
    public const IMPORT_ENTITIES_CUSTOM_FIELDS = 'bit_crm_import_entities_custom_fields';

    /**
     * Updates custom field values for an existing entity matched during CSV import.
     *
     * do_action(string $module, int $entityId, array $row, array $customMap)
     */
    public const UPDATE_IMPORT_CUSTOM_FIELDS = 'bit_crm_update_import_custom_fields';

    /**
     * Transfers custom field values from leads onto the entities they were
     * converted into, applying any per-field override values last.
     *
     * do_action(string $targetModule, array $leadIdToEntityId, array $customFieldsMapping, array $overrides)
     */
    public const TRANSFER_CONVERTED_CUSTOM_FIELDS = 'bit_crm_transfer_converted_custom_fields';

    /**
     * Extends the list of related Model classes deleted alongside an entity.
     * Used by TrashService so the pro plugin can clean up custom_field_values
     * when an entity is permanently deleted.
     *
     * apply_filters(array $relatedModels): array
     */
    public const ENTITY_RELATED_MODELS = 'bit_crm_entity_related_models';

    /**
     * Extends the admin payment-history payload (`GET invoices/{id}/payments`).
     * Free supplies the ledger: `payments` (display rows) and `summary`
     * (total/paid/due). The pro plugin merges the checkout side its panels
     * need — partial/recurring settings, provider context and options,
     * `is_payable`, `provider_locked` — and may replace `summary` with one
     * computed by its provider-bound service (partial-payment minimum).
     * Listeners may decorate the `payments` rows in place (pro relabels
     * provider rows with the provider's real name) but must not re-query
     * them: the rows are already loaded and shaped, so read them from $data.
     * $details is null when the invoice could not be totalled — leave $data
     * alone then.
     *
     * apply_filters(array $data, Invoice $invoice, ?array $details): array
     */
    public const INVOICE_PAYMENTS_DATA = 'bit_crm_invoice_payments_data';

    /**
     * Payment block of the public (token-guarded) invoice payload. Free
     * supplies the ledger half — `payments` (settled rows in the public
     * shape) and `payment_summary` — plus "checkout unavailable" defaults for
     * the rest, since collecting a payment online is a pro feature and the
     * shared payment columns must never enable it by themselves. The pro
     * plugin's InvoicePaymentHooks merges the live checkout data over those
     * defaults; like INVOICE_PAYMENTS_DATA it must not resupply `payments`.
     *
     * apply_filters(array $paymentData, Invoice $invoice, array $details): array
     */
    public const PUBLIC_INVOICE_PAYMENT_DATA = 'bit_crm_public_invoice_payment_data';

    /**
     * Localized config variables of the public invoice page (anonymous
     * visitors!). The pro plugin adds what its pay flow needs (proApiURL);
     * nothing sensitive may ever be added through this filter.
     *
     * apply_filters(array $frontendVars): array
     */
    public const PUBLIC_INVOICE_CONFIG_VARIABLES = 'bit_crm_public_invoice_config_variables';

    /**
     * Asset handles that may print on the plugin's standalone pages (public
     * invoice page, client portal) besides the plugin's own. Those pages
     * print only handles prefixed with the plugin slug, their dependencies
     * and the handles returned here — every other theme/plugin stylesheet
     * and script is dropped so it cannot restyle the app.
     *
     * apply_filters(array $handles): array
     */
    public const PUBLIC_PAGE_ASSET_HANDLES = 'bit_crm_public_page_asset_handles';

    /**
     * Adds validation rules for `customFieldsValues` to entity store/update
     * request classes.
     *
     * apply_filters(array $rules): array
     */
    public const CUSTOM_FIELD_VALUES_RULES = 'bit_crm_custom_field_values_rules';

    /**
     * Adds validation rules for `dealFieldOverrides.customFieldsValues` to the
     * lead-convert request classes.
     *
     * apply_filters(array $rules): array
     */
    public const DEAL_OVERRIDES_CUSTOM_FIELD_RULES = 'bit_crm_deal_overrides_custom_field_rules';

    /**
     * Provides the custom field keys defined for a module, used to recognise
     * custom fields in advanced (HAVING) filters.
     *
     * apply_filters(array $keys, string $module): array
     */
    public const CUSTOM_FIELDS_KEYS = 'bit_crm_custom_fields_keys';

    /**
     * Provides extra SELECT columns that pivot custom field values into a
     * module's search query result: MAX(CASE WHEN … END) AS `field_key`.
     *
     * apply_filters(string $sql, string $module): string
     */
    public const CUSTOM_FIELDS_COLUMNS = 'bit_crm_custom_fields_columns';

    /**
     * Provides the LEFT JOIN clause that attaches the custom_field_values
     * table to a module's search query.
     *
     * apply_filters(string $sql, string $module): string
     */
    public const CUSTOM_FIELDS_JOIN = 'bit_crm_custom_fields_join';

    /**
     * Validates whether an activity may be shared with a client. The client
     * portal is a pro feature, so the free plugin defines the extension point
     * and defaults to allowing the share (null); the pro plugin hooks in to
     * enforce that the contact has a portal user with the relevant capability.
     *
     * Returns null when the share is permitted, or an error array shaped
     * ['success' => false, 'errors' => string[]] when it is not.
     *
     * apply_filters(?array $error, int $entityId, string $activityType): ?array
     */
    public const VALIDATE_SHARED_ACTIVITY = 'bit_crm_validate_shared_activity';

    /**
     * Validates whether a note may be shared with a client. Mirrors
     * VALIDATE_SHARED_ACTIVITY: free defaults to allowing the share (null),
     * pro enforces the portal user's notes capability.
     *
     * apply_filters(?array $error, int $entityId): ?array
     */
    public const VALIDATE_SHARED_NOTE = 'bit_crm_validate_shared_note';

    /**
     * Validates whether an attachment may be shared with a client. Mirrors
     * VALIDATE_SHARED_NOTE: free defaults to allowing the share (null),
     * pro enforces the portal user's attachments capability.
     *
     * apply_filters(?array $error, int $entityId): ?array
     */
    public const VALIDATE_SHARED_ATTACHMENT = 'bit_crm_validate_shared_attachment';

    /**
     * Forces workflow triggers to execute inline instead of dispatching a
     * background process. Enabled while firing hooks from inside a background
     * worker (e.g. bulk lead conversion), where a nested loopback dispatch
     * would hang. Honoured by the pro workflow executor.
     *
     * apply_filters(bool $runInline): bool
     */
    public const RUN_WORKFLOW_EXECUTION_INLINE = 'bit_crm/run_workflow_execution_inline';

    /**
     * Filters the endpoints reachable with an Application Password, i.e. from
     * outside WordPress. Each entry is ['method' => 'GET', 'path' => 'contacts/{id}']
     * with the path exactly as declared in the router.
     *
     * The list is deny-by-default: anything absent is unreachable externally.
     * Append with array_merge(), never replace, and do not publish an endpoint
     * whose Request class lacks an authorize() method.
     *
     * apply_filters(array[] $routes): array[]
     */
    public const EXTERNAL_API_ALLOWED_ROUTES = 'bit_crm_external_api_allowed_routes';

    /**
     * Filters how many external API requests a single Application Password may
     * make per rate-limit window (60 seconds).
     *
     * apply_filters(int $maxPerWindow): int
     */
    public const EXTERNAL_API_RATE_LIMIT = 'bit_crm_external_api_rate_limit';

    /**
     * Extends the `additional_data` block of the opt-in wp-telemetry report
     * (fired by the bundled library, not by plugin code). Counts and slugs only.
     *
     * apply_filters(array $additionalData): array
     */
    public const TELEMETRY_ADDITIONAL_DATA = 'bit_crm_telemetry_additional_data';

    /**
     * Filters the whole wp-telemetry report last; pro adds its `pro` block here.
     *
     * apply_filters(array $report): array
     */
    public const TELEMETRY_DATA = 'bit_crm_telemetry_data';

    // -------------------------------------------------------------------------
    // Privacy tools (Tools → Export / Erase Personal Data).
    //
    // The free plugin registers one WordPress personal-data exporter and one
    // eraser (Services\Privacy\*) covering every table it owns. These hooks
    // let the pro plugin and third parties cover the data they own for the
    // same person, keyed — like WordPress itself — by email address.
    // -------------------------------------------------------------------------

    /**
     * Extends the personal-data export of an email address with additional
     * groups. $groups is a list of WordPress exporter items, each shaped
     * ['group_id', 'group_label', 'group_description', 'item_id',
     *  'data' => [['name' => label, 'value' => value], …]].
     * $context carries the located record ids keyed by module
     * ('contact', 'lead', 'deal', 'invoice' => int[]) plus the current 'page'.
     * The filter runs for every page WordPress asks for; return $groups
     * unchanged on pages you have nothing to add to.
     *
     * apply_filters(array $groups, string $email, array $context): array
     */
    public const PRIVACY_EXPORT_GROUPS = 'bit_crm_privacy_export_groups';

    /**
     * Fired right before the eraser deletes or anonymizes a batch of records,
     * while they can still be resolved by id. $strategy is
     * PersonalDataEraser::STRATEGY_DELETE (rows and their related records are
     * about to be removed) or STRATEGY_ANONYMIZE (rows are kept, personal
     * columns are blanked). Listeners remove the personal data they hold for
     * those records themselves.
     *
     * do_action(string $module, int[] $entityIds, string $strategy, string $email)
     */
    public const PRIVACY_ERASE_ENTITIES = 'bit_crm_privacy_erase_entities';

    /**
     * Filters the eraser result before it is handed back to WordPress, so
     * listeners can append their own messages or flag data they retained.
     * Shaped ['items_removed' => bool, 'items_retained' => bool,
     * 'messages' => string[], 'done' => bool]; $context is the same
     * module => ids map as PRIVACY_EXPORT_GROUPS.
     *
     * apply_filters(array $response, string $email, array $context): array
     */
    public const PRIVACY_ERASURE_RESPONSE = 'bit_crm_privacy_erasure_response';

    /**
     * Filters the record groups the header's global search covers, keyed by group
     * (and filter scope) name. The pro plugin appends its own (product, workflow).
     *
     * A group has:
     *   - 'label': plural, translated.
     *   - 'route': detail-page route, opened as '/<route>/details/<id>' (e.g. 'products').
     *   - 'format': callable(array $row): array{0: string, 1: string} -- title, subtitle.
     *   - 'listPath' (optional): list page the term is appended to, e.g. '/products?searchTerm='.
     *   - 'capability' (optional): view capability. Omit it only for a registered module,
     *     which is then checked with ModuleService::canViewModule().
     *   - 'service' (optional for a registered module, which is searched through its
     *     EntityFactory service): callable returning an object whose search(array $args)
     *     takes the list-page arguments (page, perPage, offset, searchTerm, ids, sortBy,
     *     sortOrder) and returns ['data' => rows, 'total' => int].
     *   - 'scopeOnly' (optional): searched only when picked as the filter, not under "All".
     *
     * Registered modules with a 'route' also become records activities and notes may be
     * found on, while the record is live (its model's table has `is_trash = 0`). Other keys
     * the built-in groups use are internal and may change.
     *
     * apply_filters(array $groups): array
     */
    public const GLOBAL_SEARCH_GROUPS = 'bit_crm_global_search_groups';

    // -------------------------------------------------------------------------
    // Line items — extension point implemented by the pro plugin.
    // -------------------------------------------------------------------------

    /**
     * Filters one line item's product data before it is priced and stored.
     * Fired by LineItemService for every line of a deal or invoice. $productData
     * holds the sanitized product_id, product_name, product_code, product_source,
     * unit_price, tax_rate, discount_percentage and quantity; $itemData is the
     * line as it was submitted. A listener may set `taxes` — the named taxes
     * the line carries, each ['id', 'name', 'rate', 'is_compound'] — together
     * with the combined `tax_rate` they add up to. Without a listener the line
     * keeps its single tax_rate and stores no taxes. InvoiceService reads the
     * same data while totalling an invoice.
     *
     * apply_filters(array $productData, array $itemData): array
     */
    public const LINE_ITEM_PRODUCT_DATA = 'bit_crm_line_item_product_data';

    /**
     * Notes printed under an invoice's tax rows that say why no VAT is charged
     * ("Reverse charge", "Kleinunternehmer gemäß § 19 UStG"). Fired by
     * InvoiceService::getInvoiceDetails(), so the invoice page, PDF, share
     * page and client portal all show the same notes.
     *
     * apply_filters(string[] $notes, Invoice $invoice, array $lineItems): string[]
     */
    public const INVOICE_TAX_NOTES = 'bit_crm_invoice_tax_notes';

    // -------------------------------------------------------------------------
    // Invoice PDFs and emails: extension points implemented by the pro plugin
    // (e-invoices: XML embedded in the PDF and attached to the email).
    // -------------------------------------------------------------------------

    /**
     * Filters the mPDF config of an invoice or quote PDF before it is created.
     * Fired by InvoicePdfService::createPdf() for every PDF: admin download,
     * email, public link and client portal. $documentType is
     * InvoicePdfService::DOCUMENT_INVOICE or DOCUMENT_QUOTE.
     *
     * apply_filters(array $config, string $documentType, InvoiceData $data): array
     */
    public const PDF_CONFIG = 'bit_crm_pdf_config';

    /**
     * Fires once the invoice or quote HTML is written and before the PDF is
     * output, so a listener may embed files (SetAssociatedFiles) or metadata.
     *
     * do_action(Mpdf $mpdf, string $documentType, InvoiceData $data)
     */
    public const PDF_RENDERED = 'bit_crm_pdf_rendered';

    /**
     * Filters the files attached to an invoice email; the first one is the
     * PDF. A listener that writes a file should write it inside $tempDir,
     * which is deleted once the email is sent.
     *
     * apply_filters(string[] $attachments, Invoice $invoice, string $tempDir): string[]
     */
    public const INVOICE_EMAIL_ATTACHMENTS = 'bit_crm_invoice_email_attachments';

    /**
     * Fires after an invoice email was sent, with the files it carried
     * (already deleted from disk) and the address it went to.
     *
     * do_action(Invoice $invoice, string[] $attachments, string $email)
     */
    public const INVOICE_EMAIL_SENT = 'bit_crm_invoice_email_sent';
}
