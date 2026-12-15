<?php
// ai_agent/DomainRegistry.php
// Predefined Capability Domains for A Squared Real Estate AI Orchestrator

class DomainRegistry {
    public static function getDomains(): array {
        return [
            'owner_intelligence' => [
                'name' => 'Owner & Portfolio Intelligence',
                'description' => 'Query verified Dubai property owners, multi-unit investor portfolios (canonical_owners), title deeds, phone numbers, and CSV exports.',
                'keywords' => [
                    'owner', 'owners', 'lead', 'leads', 'phone', 'phones', 'number', 'numbers',
                    'contact', 'contacts', 'unit', 'units', 'export', 'csv', 'dataset', 'download',
                    'uncontacted', 'purchaser', 'landlord', 'profile', 'investor', 'portfolio', 'whales', 'canonical'
                ],
                'tools' => ['search_owners', 'search_canonical_owners', 'get_lead_details', 'export_owners_data', 'update_owner_record']
            ],
            'market_intelligence' => [
                'name' => 'Market, DLD & Building Intelligence',
                'description' => 'Real estate DLD sales/rentals transactions (3.1M+ records), PSF, rental yields, community statistics, building 360 dossiers, and OmniSearch.',
                'keywords' => [
                    'building', 'buildings', 'community', 'communities', 'area', 'master area', 'tower',
                    'marina', 'business bay', 'downtown', 'jvc', 'palm', 'palm jumeirah', 'dubai hills',
                    'jlt', 'difc', 'burj khalifa', 'creek', 'price', 'pricing', 'average', 'sqft', 'psf', 'market',
                    'statistics', 'stats', 'transaction', 'transactions', 'dld', 'sale', 'sales', 'rent', 'rental',
                    'yield', 'roi', 'ejari', 'offplan', 'off-plan', 'omni', 'omnisearch', 'coverage', 'metro'
                ],
                'tools' => ['search_buildings', 'get_building_360', 'get_community_overview', 'get_market_statistics', 'search_dld_transactions', 'omni_search']
            ],
            'enquiries_and_pipeline' => [
                'name' => 'Leads Pipeline V2, Bayut & Team Operations',
                'description' => 'Voice Outreach V2 qualification funnel (master_leads_v2), Bayut inbound enquiries & inventory, WhatsApp outreach, company KPIs, staff directory, and flexible dynamic Supabase queries.',
                'keywords' => [
                    'bayut', 'enquiry', 'enquiries', 'inbound', 'whatsapp', 'funnel', 'pipeline', 'v2',
                    'fresh', 'retry', 'exhausted', 'suppressed', 'needs_human', 'callback', 'handoff',
                    'scheduled', 'queue', 'team', 'staff', 'employee', 'employees', 'overview', 'business',
                    'company', 'status', 'table', 'database', 'supabase', 'query', 'how many', 'count'
                ],
                'tools' => ['get_leads_pipeline_overview', 'search_inbound_enquiries', 'get_company_intelligence', 'query_supabase_table']
            ],
            'crm_operations' => [
                'name' => 'CRM Operations (Bitrix24)',
                'description' => 'Lead ingestion, broker assignment, and Bitrix24 CRM pipeline synchronizations.',
                'keywords' => [
                    'crm', 'bitrix', 'bitrix24', 'push', 'sync', 'assign', 'assigned', 'agent',
                    'broker', 'deal', 'stage', 'melanie', 'vikram'
                ],
                'tools' => ['push_to_bitrix_crm']
            ],
            'listing_operations' => [
                'name' => 'Listing Studio & Marketing Content',
                'description' => 'Property listings management, status updates, and AI copywriting.',
                'keywords' => [
                    'listing', 'listings', 'studio', 'property', 'properties', 'apartment', 'villa',
                    'penthouse', 'townhouse', 'description', 'marketing', 'copy', 'brochure', 'status',
                    'create listing', 'new listing', 'reference'
                ],
                'tools' => ['list_property_listings', 'get_listing_details', 'create_property_listing', 'update_listing_status', 'generate_ai_listing_description']
            ],
            'voice_intelligence' => [
                'name' => 'AI Voice Telephony & Daily Audits',
                'description' => 'Vapi telephony call logs, call attempts, audio recordings (WAV), transcripts, semantic intent evaluation, and official daily audit PDFs.',
                'keywords' => [
                    'voice', 'call', 'calls', 'recording', 'recordings', 'audio', 'wav', 'transcript',
                    'transcripts', 'telephony', 'vapi', 'audit', 'daily audit', 'pdf', 'dialer',
                    'drop', 'qualified', 'duration', 'interested', 'appointment', 'attempt', 'attempts'
                ],
                'tools' => ['get_lead_call_intelligence', 'list_call_logs', 'fetch_call_transcripts_batch', 'search_calls_semantic_workflow', 'get_voice_agent_analytics', 'get_daily_audit_report']
            ],
            'automation_operations' => [
                'name' => 'Automation & Data Hygiene',
                'description' => 'n8n automation health, workflow events, UAE phone normalization, CRM quality reviews, and data library files.',
                'keywords' => [
                    'n8n', 'workflow', 'workflows', 'automation', 'health',
                    'error', 'errors', 'trigger', 'clean', 'cleaning', 'hygiene', 'normalize',
                    'e164', 'carrier', 'etisalat', 'du', 'catalog', 'library', 'source', 'parquet', 'quality', 'review'
                ],
                'tools' => ['list_workflows', 'get_workflow_health', 'trigger_workflow_execution', 'get_data_cleaning_metrics', 'normalize_phone_number', 'query_data_catalog']
            ]
        ];
    }

    public static function route(string $userQuery): array {
        $q = strtolower($userQuery);
        $domains = self::getDomains();
        $matchedDomains = [];
        $matchedTools = ['navigate_dashboard', 'query_supabase_table'];

        foreach ($domains as $domainKey => $domain) {
            $score = 0;
            foreach ($domain['keywords'] as $kw) {
                if (stripos($q, $kw) !== false) {
                    $score += 1;
                }
            }
            if ($score > 0) {
                $matchedDomains[$domainKey] = $score;
                foreach ($domain['tools'] as $tool) {
                    $matchedTools[] = $tool;
                }
            }
        }

        // If no specific domain matched, assemble core broad tools so user can ask anything
        if (empty($matchedDomains)) {
            $matchedDomains = array_keys($domains);
            foreach ($domains as $domain) {
                $matchedTools = array_merge($matchedTools, $domain['tools']);
            }
        }

        return [
            'domains' => array_keys($matchedDomains),
            'tools' => array_values(array_unique($matchedTools))
        ];
    }
}
