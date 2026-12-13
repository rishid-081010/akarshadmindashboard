<?php
// ai_agent/ToolRegistry.php
// Centralized Registry for all Enterprise Capabilities with JSON Schemas, Risk Levels, and Compact Catalogs

class ToolRegistry {
    public const RISK_READ = 'READ';
    public const RISK_WRITE = 'WRITE';
    public const RISK_HIGH_IMPACT = 'HIGH_IMPACT';

    public static function getRegistry(): array {
        return [
            // --- 1. Owner & Portfolio Intelligence ---
            'search_owners' => [
                'name' => 'search_owners',
                'domain' => 'owner_intelligence',
                'description' => 'Searches verified owner records in Supabase (owners_data) by name, nationality, area (expands DLD/marketing aliases), building, unit, phone, or bedroom count.',
                'risk_level' => self::RISK_READ,
                'permission' => 'read:owners',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'query' => ['type' => 'string', 'description' => 'Fuzzy search term for name, phone, building, or ID'],
                        'nationality' => ['type' => 'string', 'description' => 'Owner nationality/country (standardized country name, e.g. India, United Kingdom, United Arab Emirates)'],
                        'area' => ['type' => 'string', 'description' => 'Community name (e.g. Dubai Marina, Business Bay, Downtown Dubai, JVC, Palm Jumeirah)'],
                        'building' => ['type' => 'string', 'description' => 'Specific building name'],
                        'unit_number' => ['type' => 'string', 'description' => 'Specific unit/apartment/villa number (e.g. 1204, 412)'],
                        'bedrooms' => ['type' => 'number', 'description' => 'Bedrooms count (0 for studio)'],
                        'has_phone' => ['type' => 'boolean', 'description' => 'Only return records with verified phone numbers'],
                        'bitrix_synced' => ['type' => 'boolean', 'description' => 'True for synced to CRM, false for unpushed leads'],
                        'limit' => ['type' => 'number', 'description' => 'Number of records to return (default 5, max 20)']
                    ]
                ]
            ],
            'search_canonical_owners' => [
                'name' => 'search_canonical_owners',
                'domain' => 'owner_intelligence',
                'description' => 'Searches deduplicated multi-property owner & investor portfolios (canonical_owners) by portfolio unit count, valuation, nationality, area, or name.',
                'risk_level' => self::RISK_READ,
                'permission' => 'read:owners',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'query' => ['type' => 'string', 'description' => 'Owner name, phone, canonical_owner_id, or nationality'],
                        'nationality' => ['type' => 'string', 'description' => 'Investor nationality/country (standardized country name, e.g. India, United Kingdom, United Arab Emirates)'],
                        'area' => ['type' => 'string', 'description' => 'Primary community'],
                        'building' => ['type' => 'string', 'description' => 'Primary building'],
                        'min_units' => ['type' => 'number', 'description' => 'Minimum portfolio units owned (e.g. 2, 5, 10 for whales)'],
                        'has_phone' => ['type' => 'boolean', 'description' => 'Only return investors with phone numbers'],
                        'ownership_type' => ['type' => 'string', 'description' => 'e.g. OWNER, INDIVIDUAL, CORPORATE'],
                        'limit' => ['type' => 'number', 'description' => 'Max results (default 10, max 25)']
                    ]
                ]
            ],
            'get_lead_details' => [
                'name' => 'get_lead_details',
                'domain' => 'owner_intelligence',
                'description' => 'Fetches the complete 360 profile of an owner/lead across owners_data, master_leads_v2, and canonical_owners by lead_id, owner_id, DEED-OWN-/EID- ID, phone, UUID, or numeric ID.',
                'risk_level' => self::RISK_READ,
                'permission' => 'read:owners',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'lead_id' => ['type' => 'string', 'description' => 'The lead or owner ID, canonical ID, phone, UUID, or raw number (e.g. 1763175, LEAD-1763175, OWN-1763175, DEED-OWN-..., EID-...)']
                    ],
                    'required' => ['lead_id']
                ]
            ],
            'export_owners_data' => [
                'name' => 'export_owners_data',
                'domain' => 'owner_intelligence',
                'description' => 'Generates a downloadable CSV dataset export of owner records filtered by community, building, nationality, bedrooms, or phone availability.',
                'risk_level' => self::RISK_WRITE,
                'permission' => 'export:owners',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'area' => ['type' => 'string', 'description' => 'Master community filter'],
                        'building' => ['type' => 'string', 'description' => 'Building filter'],
                        'nationality' => ['type' => 'string', 'description' => 'Nationality/country filter (standardized country name, e.g. United Kingdom, India, United Arab Emirates)'],
                        'bedrooms' => ['type' => 'number', 'description' => 'Bedrooms filter (0 for studio)'],
                        'query' => ['type' => 'string', 'description' => 'Optional name/keyword filter'],
                        'has_phone' => ['type' => 'boolean', 'description' => 'Only include owners with phones'],
                        'limit' => ['type' => 'number', 'description' => 'Max records to export (default 25, max 200)']
                    ]
                ]
            ],
            'update_owner_record' => [
                'name' => 'update_owner_record',
                'domain' => 'owner_intelligence',
                'description' => 'Updates owner/lead fields in Supabase such as normalized phone, email, assigned agent, or notes.',
                'risk_level' => self::RISK_HIGH_IMPACT,
                'permission' => 'write:owners',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'lead_id' => ['type' => 'string', 'description' => 'The lead or owner ID to update'],
                        'phone' => ['type' => 'string', 'description' => 'Updated phone number'],
                        'email' => ['type' => 'string', 'description' => 'Updated email address'],
                        'assigned_agent' => ['type' => 'string', 'description' => 'Assigned broker name']
                    ],
                    'required' => ['lead_id']
                ]
            ],

            // --- 2. Buildings, Market Benchmarks & DLD Transactions ---
            'search_buildings' => [
                'name' => 'search_buildings',
                'domain' => 'market_intelligence',
                'description' => 'Searches the building directory across Dubai communities (with DLD alias expansion), total units, and phone coverage %.',
                'risk_level' => self::RISK_READ,
                'permission' => 'read:buildings',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'query' => ['type' => 'string', 'description' => 'Building name search'],
                        'master_area' => ['type' => 'string', 'description' => 'Master community'],
                        'property_category' => ['type' => 'string', 'enum' => ['Residential', 'Commercial']],
                        'min_units' => ['type' => 'number', 'description' => 'Minimum unit count'],
                        'limit' => ['type' => 'number', 'description' => 'Max results (default 10)']
                    ]
                ]
            ],
            'get_building_360' => [
                'name' => 'get_building_360',
                'domain' => 'market_intelligence',
                'description' => 'Retrieves a full building dossier including units count, owners, phone contacts, coverage %, DLD price PSF, rental yield %, nearest metro/mall, and sample units.',
                'risk_level' => self::RISK_READ,
                'permission' => 'read:buildings',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'building_name' => ['type' => 'string', 'description' => 'Exact or partial building name']
                    ],
                    'required' => ['building_name']
                ]
            ],
            'get_community_overview' => [
                'name' => 'get_community_overview',
                'domain' => 'market_intelligence',
                'description' => 'Calculates community-wide stats (total buildings, units, contacts, coverage %, plus DLD median PSF, annual rent, and gross yield %) across both DLD and marketing names.',
                'risk_level' => self::RISK_READ,
                'permission' => 'read:buildings',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'community' => ['type' => 'string', 'description' => 'Community name (e.g. Business Bay, Dubai Marina, Downtown, JVC, Palm Jumeirah)']
                    ],
                    'required' => ['community']
                ]
            ],
            'get_market_statistics' => [
                'name' => 'get_market_statistics',
                'domain' => 'market_intelligence',
                'description' => 'Calculates comprehensive DLD & owner market stats: median sale PSF, YoY price change %, median annual rent, gross rental yield %, and average/min/max AED prices.',
                'risk_level' => self::RISK_READ,
                'permission' => 'read:market',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'area' => ['type' => 'string', 'description' => 'Community name (e.g. Business Bay, Downtown, Dubai Marina, JVC)'],
                        'bedrooms' => ['type' => 'number', 'description' => 'Optional bedroom filter (0 for studio)']
                    ],
                    'required' => ['area']
                ]
            ],
            'search_dld_transactions' => [
                'name' => 'search_dld_transactions',
                'domain' => 'market_intelligence',
                'description' => 'Searches Dubai Land Department (DLD) sales & rentals across recent live transactions (asq_transactions), historical sales (dubai_sales), rentals (dubai_rentals), and area/building benchmarks.',
                'risk_level' => self::RISK_READ,
                'permission' => 'read:market',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'dataset' => ['type' => 'string', 'enum' => ['recent', 'sales', 'rentals', 'benchmarks'], 'description' => 'Dataset: recent (asq_transactions up to Nov 2026), sales (dubai_sales), rentals (dubai_rentals), benchmarks'],
                        'area' => ['type' => 'string', 'description' => 'Community / DLD area name'],
                        'building' => ['type' => 'string', 'description' => 'Building or project name'],
                        'property_type' => ['type' => 'string', 'description' => 'Unit, Villa, Land, Building (omit unless filtering a specific property type; do NOT pass Residential/Commercial for sales)'],
                        'bedrooms' => ['type' => 'string', 'description' => 'e.g. 1 B/R, 2 B/R, Studio, or numeric'],
                        'min_price' => ['type' => 'number', 'description' => 'Minimum AED price/rent'],
                        'max_price' => ['type' => 'number', 'description' => 'Maximum AED price/rent'],
                        'date_from' => ['type' => 'string', 'description' => 'Start date YYYY-MM-DD'],
                        'date_to' => ['type' => 'string', 'description' => 'End date YYYY-MM-DD'],
                        'limit' => ['type' => 'number', 'description' => 'Max rows (default 10, max 25)']
                    ]
                ]
            ],
            'omni_search' => [
                'name' => 'omni_search',
                'domain' => 'market_intelligence',
                'description' => 'Universal cross-entity search across owners, buildings, master_leads_v2, listings, Bayut enquiries/inventory, DLD transactions, and company staff.',
                'risk_level' => self::RISK_READ,
                'permission' => 'read:general',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'query' => ['type' => 'string', 'description' => 'Keyword, name, phone, building, or reference number']
                    ],
                    'required' => ['query']
                ]
            ],

            // --- 3. Leads V2 Pipeline, Bayut Inbound & Company Overview ---
            'get_leads_pipeline_overview' => [
                'name' => 'get_leads_pipeline_overview',
                'domain' => 'enquiries_and_pipeline',
                'description' => 'Inspects the live Voice Outreach V2 & WhatsApp pipeline (master_leads_v2 + SQL funnel views: qualified, needs_human callbacks, fresh queue, retry_pending, exhausted, suppressed, active calls).',
                'risk_level' => self::RISK_READ,
                'permission' => 'read:owners',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'stage' => ['type' => 'string', 'enum' => ['summary', 'qualified', 'needs_human', 'fresh', 'retry_pending', 'exhausted', 'suppressed', 'currently_calling', 'scheduled'], 'description' => 'Pipeline view or summary funnel breakdown'],
                        'area' => ['type' => 'string', 'description' => 'Filter by property_location'],
                        'listing_intent' => ['type' => 'string', 'enum' => ['rent', 'sell', 'both', 'unknown'], 'description' => 'Filter by listing_intent'],
                        'search' => ['type' => 'string', 'description' => 'Search lead name, phone, or notes'],
                        'limit' => ['type' => 'number', 'description' => 'Max leads to return (default 10, max 25)']
                    ]
                ]
            ],
            'search_inbound_enquiries' => [
                'name' => 'search_inbound_enquiries',
                'domain' => 'enquiries_and_pipeline',
                'description' => 'Searches Bayut inbound portal enquiries (live through today), Bayut inventory listings, and WhatsApp outreach/chat messages.',
                'risk_level' => self::RISK_READ,
                'permission' => 'read:owners',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'source' => ['type' => 'string', 'enum' => ['all', 'enquiries', 'inventory', 'whatsapp'], 'description' => 'Source filter (default all)'],
                        'status' => ['type' => 'string', 'description' => 'Status or stage filter (e.g. handed_off, pending, sent)'],
                        'search' => ['type' => 'string', 'description' => 'Search enquirer name, building, phone, or agent'],
                        'limit' => ['type' => 'number', 'description' => 'Max records per section (default 10, max 25)']
                    ]
                ]
            ],
            'get_company_intelligence' => [
                'name' => 'get_company_intelligence',
                'domain' => 'enquiries_and_pipeline',
                'description' => 'Fetches high-level A-Squared executive dashboard metrics, staff/employee directory (roles, departments), CRM quality review queue, Vapi capacity, and recent workflow events.',
                'risk_level' => self::RISK_READ,
                'permission' => 'read:general',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'scope' => ['type' => 'string', 'enum' => ['executive_summary', 'team', 'quality_reviews', 'capacity', 'workflow_events'], 'description' => 'Intelligence scope (default executive_summary)'],
                        'search' => ['type' => 'string', 'description' => 'Optional name/role/event filter'],
                        'limit' => ['type' => 'number', 'description' => 'Max records (default 15, max 35)']
                    ]
                ]
            ],
            'query_supabase_table' => [
                'name' => 'query_supabase_table',
                'domain' => 'enquiries_and_pipeline',
                'description' => 'Executes a safe read-only dynamic query on any approved Supabase table or view with custom filters, ordering, and fast counting. Strictly blocks sensitive credential tables/columns.',
                'risk_level' => self::RISK_READ,
                'permission' => 'read:general',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'table' => ['type' => 'string', 'description' => 'Approved table or view name (e.g. master_leads_v2, owners_data, vapi_call_logs, call_attempts, bayut_inbound_enquiries, asq_transactions, dubai_sales, dubai_rentals, view_qualified_leads, view_needs_human, scheduled_calls, dashboard_employees, workflow_events)'],
                        'select' => ['type' => 'string', 'description' => 'Optional comma-separated column names'],
                        'filters' => [
                            'type' => 'array',
                            'items' => [
                                'type' => 'object',
                                'properties' => [
                                    'column' => ['type' => 'string'],
                                    'op' => ['type' => 'string', 'enum' => ['eq', 'neq', 'ilike', 'gt', 'gte', 'lt', 'lte', 'is', 'not.is']],
                                    'value' => ['type' => 'string']
                                ]
                            ],
                            'description' => 'Filter predicates'
                        ],
                        'or' => ['type' => 'string', 'description' => 'Optional PostgREST or(...) filter clause without leading or='],
                        'order_by' => ['type' => 'string', 'description' => 'e.g. created_at.desc.nullslast'],
                        'limit' => ['type' => 'number', 'description' => 'Max rows 1-25 (default 10)'],
                        'count_only' => ['type' => 'boolean', 'description' => 'If true, returns total count + minimal sample']
                    ],
                    'required' => ['table']
                ]
            ],
            'execute_readonly_analytics_sql' => [
                'name' => 'execute_readonly_analytics_sql',
                'domain' => 'enquiries_and_pipeline',
                'description' => 'TIER 2 FALLBACK: Generates and executes a guarded read-only PostgreSQL SELECT/WITH query via SqlGuard + exec_readonly_ai_sql RPC ONLY when Tier 1 tools cannot handle complex JOINs, GROUP BYs, COUNT FILTER, DATE_TRUNC, or tables without dedicated tools.',
                'risk_level' => self::RISK_READ,
                'permission' => 'read:analytics_sql',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'analytical_goal' => ['type' => 'string', 'description' => 'Precise description of the metrics, joins, groupings, and filters needed'],
                        'sql' => ['type' => 'string', 'description' => 'Optional validated read-only SELECT or WITH query']
                    ],
                    'required' => ['analytical_goal']
                ]
            ],

            // --- 4. CRM Operations (Bitrix24) ---
            'push_to_bitrix_crm' => [
                'name' => 'push_to_bitrix_crm',
                'domain' => 'crm_operations',
                'description' => 'Pushes a qualified lead into Bitrix24 CRM and tags the assigned agent.',
                'risk_level' => self::RISK_HIGH_IMPACT,
                'permission' => 'write:crm',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'lead_id' => ['type' => 'string', 'description' => 'The lead ID to push'],
                        'assigned_agent' => ['type' => 'string', 'description' => 'Agent name (defaults to Melanie Simsiman)']
                    ],
                    'required' => ['lead_id']
                ]
            ],

            // --- 5. Listing Studio ---
            'list_property_listings' => [
                'name' => 'list_property_listings',
                'domain' => 'listing_operations',
                'description' => 'Lists property listings from the Listing Studio with status (completed, active, draft), price, bedrooms, and image counts.',
                'risk_level' => self::RISK_READ,
                'permission' => 'read:listings',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'status' => ['type' => 'string', 'description' => 'Filter by status (all, completed, active, draft)'],
                        'property_type' => ['type' => 'string', 'description' => 'Apartment, Villa, Penthouse, etc.'],
                        'limit' => ['type' => 'number', 'description' => 'Max records (default 10)']
                    ]
                ]
            ],
            'get_listing_details' => [
                'name' => 'get_listing_details',
                'domain' => 'listing_operations',
                'description' => 'Fetches detailed info for a listing by ID or reference code.',
                'risk_level' => self::RISK_READ,
                'permission' => 'read:listings',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'identifier' => ['type' => 'string', 'description' => 'Listing ID or reference code (e.g. ASQ-DAN-1025)']
                    ],
                    'required' => ['identifier']
                ]
            ],
            'create_property_listing' => [
                'name' => 'create_property_listing',
                'domain' => 'listing_operations',
                'description' => 'Creates a new property listing record in the Listing Studio.',
                'risk_level' => self::RISK_HIGH_IMPACT,
                'permission' => 'write:listings',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'name' => ['type' => 'string', 'description' => 'Property title (e.g. Dania 1 Unit 1025)'],
                        'reference' => ['type' => 'string', 'description' => 'Unique reference code (e.g. ASQ-DAN-1025)'],
                        'property_type' => ['type' => 'string', 'description' => 'Apartment, Villa, Townhouse, Penthouse'],
                        'prompt' => ['type' => 'string', 'description' => 'AI marketing prompt or property notes'],
                        'status' => ['type' => 'string', 'description' => 'Status: completed, active, or draft']
                    ],
                    'required' => ['name']
                ]
            ],
            'update_listing_status' => [
                'name' => 'update_listing_status',
                'domain' => 'listing_operations',
                'description' => 'Updates the status of a property listing in the Listing Studio.',
                'risk_level' => self::RISK_HIGH_IMPACT,
                'permission' => 'write:listings',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'identifier' => ['type' => 'string', 'description' => 'Listing ID or reference code'],
                        'status' => ['type' => 'string', 'enum' => ['completed', 'active', 'draft', 'archived'], 'description' => 'Target status']
                    ],
                    'required' => ['identifier', 'status']
                ]
            ],
            'generate_ai_listing_description' => [
                'name' => 'generate_ai_listing_description',
                'domain' => 'listing_operations',
                'description' => 'Generates high-converting luxury Dubai real estate marketing copy and descriptions for a listing.',
                'risk_level' => self::RISK_READ,
                'permission' => 'read:listings',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'property_name' => ['type' => 'string', 'description' => 'Property name'],
                        'community' => ['type' => 'string', 'description' => 'Location / Community'],
                        'property_type' => ['type' => 'string', 'description' => 'Apartment, Villa, Penthouse'],
                        'bedrooms' => ['type' => 'number', 'description' => 'Bedroom count'],
                        'price_aed' => ['type' => 'string', 'description' => 'Price string (e.g. AED 2,500,000)'],
                        'features' => ['type' => 'string', 'description' => 'Key amenities and luxury highlights']
                    ],
                    'required' => ['property_name', 'community']
                ]
            ],

            // --- 6. Voice Telephony & Daily Audits ---
            'get_lead_call_intelligence' => [
                'name' => 'get_lead_call_intelligence',
                'domain' => 'voice_intelligence',
                'description' => 'Fetches recorded AI Voice Agent call transcript, executive summary, duration, and playable WAV recording URL for a specific call UUID, lead ID, phone number, OR explicit latest=true (optionally with offset/min_duration). Requires explicit identifier or latest=true.',
                'risk_level' => self::RISK_READ,
                'permission' => 'read:voice',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'call_id' => ['type' => 'string', 'description' => 'Canonical RFC-4122 / RFC-9562 UUID string of the call'],
                        'lead_id' => ['type' => 'string', 'description' => 'The lead or owner ID (e.g. 89042, 1763175, or UUID)'],
                        'phone' => ['type' => 'string', 'description' => 'Customer phone number (e.g. +971508954429)'],
                        'latest' => ['type' => 'boolean', 'description' => 'Set true ONLY when requesting latest/any recorded call without specific call_id/lead_id/phone'],
                        'interested' => ['type' => 'boolean', 'description' => 'Set true when user specifically asks for a call recording of an interested/qualified seller or lead'],
                        'min_duration' => ['type' => 'number', 'description' => 'Optional minimum duration seconds when latest=true (e.g. 20 or 45)'],
                        'offset' => ['type' => 'number', 'description' => 'Skip first N recordings when latest=true (e.g. offset=1 for another/second recording)']
                    ]
                ],
                'returns' => [
                    'found' => 'boolean',
                    'identity_match' => 'string: exact_unique | ambiguous_multiple_owners | ambiguous_candidate_phone_matches | unmatched_in_owners_db | none',
                    'owner' => 'object or null (strictly null if ambiguous)',
                    'candidate_owners' => 'array of candidate owner records',
                    'matched_owners_count' => 'number: total matching candidate owner records',
                    'call' => 'object with call_id, duration_seconds, summary, transcript, transcript_status, recording_url'
                ]
            ],
            'list_call_logs' => [
                'name' => 'list_call_logs',
                'domain' => 'voice_intelligence',
                'description' => 'Lists AI voice telephony call logs with composite ordering, optional date bounds (omit date filters to scan across entire history), recording/keyword filtering, and HMAC pagination.',
                'risk_level' => self::RISK_READ,
                'permission' => 'read:voice',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'date_preset' => ['type' => 'string', 'enum' => ['this_week', 'last_week', 'last_7_days', 'today'], 'description' => 'Relative date shortcut ONLY when user requested recent dates. Omit for full archive search.'],
                        'date_from' => ['type' => 'string', 'description' => 'Explicit start date YYYY-MM-DD or ISO'],
                        'date_to' => ['type' => 'string', 'description' => 'Explicit end date YYYY-MM-DD or ISO'],
                        'pagination_token' => ['type' => 'string', 'description' => 'HMAC token for offset > 0'],
                        'search_upper_bound' => ['type' => 'string'],
                        'pagination_snapshot' => ['type' => 'string'],
                        'status' => ['type' => 'string', 'description' => 'Call status filter'],
                        'assistant_id' => ['type' => 'string', 'description' => 'Vapi assistantId UUID filter'],
                        'phone' => ['type' => 'string', 'description' => 'Customer phone number filter'],
                        'broker_id' => ['type' => 'string', 'description' => 'Vapi account or broker identifier filter'],
                        'min_duration' => ['type' => 'number', 'description' => 'Minimum duration in seconds'],
                        'has_recording' => ['type' => 'boolean', 'description' => 'Set true to return only calls with playable audio recording_url'],
                        'keyword' => ['type' => 'string', 'description' => 'Search summary or caller keyword'],
                        'limit' => ['type' => 'number', 'description' => 'Max records per page, 1-50 (default 20)'],
                        'offset' => ['type' => 'number', 'description' => 'Pagination offset, 0-1000 (default 0)']
                    ]
                ]
            ],
            'fetch_call_transcripts_batch' => [
                'name' => 'fetch_call_transcripts_batch',
                'domain' => 'voice_intelligence',
                'description' => 'Batches full conversation transcripts and summaries for up to 10 verified call UUIDs with continuation chunking and payload budgeting.',
                'risk_level' => self::RISK_READ,
                'permission' => 'read:voice',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'call_ids' => ['type' => 'array', 'items' => ['type' => 'string'], 'description' => 'List of call UUIDs (max 10)'],
                        'offset_chars' => ['type' => 'number', 'description' => 'Character offset (default 0)'],
                        'max_chars_per_call' => ['type' => 'number', 'description' => 'Max chars per snippet (default 3000)']
                    ],
                    'required' => ['call_ids']
                ]
            ],
            'search_calls_semantic_workflow' => [
                'name' => 'search_calls_semantic_workflow',
                'domain' => 'voice_intelligence',
                'description' => 'Executes bounded multi-stage call retrieval across dates, soft-prioritizes owner records by area/type without dropping unmatched calls, and returns transcripts for LLM intent evaluation.',
                'risk_level' => self::RISK_READ,
                'permission' => 'read:voice',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'date_preset' => ['type' => 'string', 'enum' => ['this_week', 'last_week', 'last_7_days', 'today']],
                        'date_from' => ['type' => 'string'],
                        'date_to' => ['type' => 'string'],
                        'min_duration' => ['type' => 'number', 'description' => 'Minimum call duration in seconds (default 20)'],
                        'master_area' => ['type' => 'string'],
                        'property_type' => ['type' => 'string'],
                        'has_recording' => ['type' => 'boolean'],
                        'keyword' => ['type' => 'string'],
                        'max_pages' => ['type' => 'number'],
                        'page_size' => ['type' => 'number'],
                        'max_transcripts_to_fetch' => ['type' => 'number'],
                        'limit' => ['type' => 'number', 'description' => 'Alias for max_transcripts_to_fetch (default 8, max 15)']
                    ]
                ]
            ],
            'get_voice_agent_analytics' => [
                'name' => 'get_voice_agent_analytics',
                'domain' => 'voice_intelligence',
                'description' => 'Calculates live telephony performance from vapi_call_logs, call_attempts, and master_leads_v2 pipeline views.',
                'risk_level' => self::RISK_READ,
                'permission' => 'read:voice',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'scope' => ['type' => 'string', 'enum' => ['today', 'overall']]
                    ]
                ]
            ],
            'get_daily_audit_report' => [
                'name' => 'get_daily_audit_report',
                'domain' => 'voice_intelligence',
                'description' => 'Lists or retrieves verified daily AI voice agent call audit PDFs and telephony live telemetry (Total calls, calls >= 15s, drop rates). EXCLUSIVELY for phone call audits. NEVER call this for automation or workflow audits.',
                'risk_level' => self::RISK_READ,
                'permission' => 'read:voice',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'date' => ['type' => 'string', 'description' => 'YYYY-MM-DD (e.g. 2026-10-13), "latest", "today", "yesterday", or "list" to inspect all available PDFs'],
                        'category' => ['type' => 'string', 'enum' => ['all', 'leads', 'drops', 'summary']]
                    ]
                ]
            ],

            // --- 7. Automation & Data Hygiene ---
            'list_workflows' => [
                'name' => 'list_workflows',
                'domain' => 'automation_operations',
                'description' => 'Lists all n8n automation pipelines with current active status, health, and execution metrics.',
                'risk_level' => self::RISK_READ,
                'permission' => 'read:workflows',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'status' => ['type' => 'string', 'enum' => ['all', 'active', 'error']]
                    ]
                ]
            ],
            'get_workflow_health' => [
                'name' => 'get_workflow_health',
                'domain' => 'automation_operations',
                'description' => 'Checks current n8n telemetry, error rates, and active background workflow status.',
                'risk_level' => self::RISK_READ,
                'permission' => 'read:workflows',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'filter' => ['type' => 'string', 'enum' => ['all', 'errors', 'active']]
                    ]
                ]
            ],
            'trigger_workflow_execution' => [
                'name' => 'trigger_workflow_execution',
                'domain' => 'automation_operations',
                'description' => 'Triggers a manual execution of a specific n8n background automation workflow.',
                'risk_level' => self::RISK_HIGH_IMPACT,
                'permission' => 'write:workflows',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'workflow_name' => ['type' => 'string']
                    ],
                    'required' => ['workflow_name']
                ]
            ],
            'get_data_cleaning_metrics' => [
                'name' => 'get_data_cleaning_metrics',
                'domain' => 'automation_operations',
                'description' => 'Returns live data hygiene metrics directly from Supabase across owners_data, verified_owners_data_v1, canonical_owners, master_leads_v2, CRM quality reviews, and DNC suppressions.',
                'risk_level' => self::RISK_READ,
                'permission' => 'read:data',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'scope' => ['type' => 'string', 'enum' => ['all', 'hygiene']]
                    ]
                ]
            ],
            'normalize_phone_number' => [
                'name' => 'normalize_phone_number',
                'domain' => 'automation_operations',
                'description' => 'Validates and formats a raw phone number into standard UAE E.164 (+971) and identifies carrier (du, Etisalat, Virgin).',
                'risk_level' => self::RISK_READ,
                'permission' => 'read:data',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'raw_phone' => ['type' => 'string']
                    ],
                    'required' => ['raw_phone']
                ]
            ],
            'query_data_catalog' => [
                'name' => 'query_data_catalog',
                'domain' => 'automation_operations',
                'description' => 'Searches the ingested data source catalog, top vendor source files in owners_data, and quality review queues.',
                'risk_level' => self::RISK_READ,
                'permission' => 'read:data',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'search' => ['type' => 'string', 'description' => 'Filename or area keyword'],
                        'status' => ['type' => 'string', 'enum' => ['all', 'processed', 'duplicate']]
                    ]
                ]
            ],
            'navigate_dashboard' => [
                'name' => 'navigate_dashboard',
                'domain' => 'shared_utility',
                'description' => 'Switches the user dashboard tab and applies search filters.',
                'risk_level' => self::RISK_READ,
                'permission' => 'read:general',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'tab' => ['type' => 'string', 'enum' => ['overview', 'owners', 'buildings', 'search', 'workflows', 'sources', 'leads', 'listing', 'voice', 'agent', 'activity', 'settings']],
                        'filters' => ['type' => 'object']
                    ],
                    'required' => ['tab']
                ]
            ],
            'get_dashboard_guide' => [
                'name' => 'get_dashboard_guide',
                'domain' => 'shared_utility',
                'description' => 'Returns the curated how-to guide and verified Supabase screenshots of buttons/features for a specific dashboard subtab/domain when a user asks how or where to perform a task in the dashboard.',
                'risk_level' => self::RISK_READ,
                'permission' => 'read:general',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'domain' => [
                            'type' => 'string',
                            'enum' => ['login', 'sidebar', 'overview', 'owners', 'owner_360', 'buildings', 'search', 'workflows', 'data_cleaning', 'data_library', 'listing_studio', 'listing_detail', 'voice_agent', 'ai_agent', 'my_activity', 'support_tickets', 'roles', 'settings'],
                            'description' => 'Exact dashboard module/subtab matching the user question'
                        ],
                        'user_question' => ['type' => 'string', 'description' => 'The button, feature, or workflow the user wants to find']
                    ],
                    'required' => ['domain']
                ]
            ]
        ];
    }

    public static function getTool(string $name): ?array {
        $reg = self::getRegistry();
        return $reg[$name] ?? null;
    }

    public static function getOpenAiSchemas(array $toolNames): array {
        $reg = self::getRegistry();
        $schemas = [];
        foreach ($toolNames as $name) {
            if (isset($reg[$name])) {
                $tool = $reg[$name];
                $schemas[] = [
                    'type' => 'function',
                    'function' => [
                        'name' => $tool['name'],
                        'description' => $tool['description'],
                        'parameters' => $tool['parameters']
                    ]
                ];
            }
        }
        return $schemas;
    }

    /**
     * Generates a compact token-efficient signature catalog (~650 tokens) for all registered tools
     * so the Unified Planner sees EVERY capability without hitting rate limits.
     */
    public static function getCompactCatalogPrompt(): string {
        return <<<CATALOG
1. OWNERS & PORTFOLIOS:
   - search_owners(query?,nationality?,area?,building?,unit_number?,bedrooms?,has_phone?,bitrix_synced?,limit?) -> owners_data (use standardized country names, not demonyms; do NOT pass building unless user named a specific building; do NOT put generic words like 'numbers'/'owners'/'studio' in query when structured filters are set; bitrix_synced is read-only)
   - search_canonical_owners(query?,nationality?,area?,building?,min_units?,has_phone?,ownership_type?,limit?) -> investor portfolios (canonical_owners ONLY — NEVER for buildings/Commercial directory; use ownership_type='investor' or min_units>=2 for multi-unit portfolios)
   - get_lead_details(lead_id) -> owner/lead 360 across owners_data, master_leads_v2 & canonical_owners (supports OWN-, LEAD-, DEED-OWN-, EID-, phone, UUID)
   - export_owners_data(area?,building?,nationality?,bedrooms?,query?,has_phone?,limit?) -> downloadable CSV
2. BUILDINGS, DLD MARKET & TRANSACTIONS:
   - search_buildings(query?,master_area?,property_category?:Residential|Commercial,min_units?,limit?) -> canonical_buildings directory (ALWAYS use for building directory searches, Residential/Commercial property_category, min_units, and contact coverage %)
   - get_building_360(building_name) -> dossier + units + DLD yield/PSF/metro (ALWAYS use for any specific named building or tower; for multi-building comparisons, call once per building!)
   - get_community_overview(community) -> community buildings/units/coverage + DLD yield & benchmarks
   - get_market_statistics(area,bedrooms?) -> community-level DLD sales PSF, YoY%, median rent, gross yield% (ONLY for communities/areas, NEVER for specific building names!)
   - search_dld_transactions(dataset?:recent|sales|rentals|benchmarks,area?,building?,property_type?,bedrooms?,min_price?,max_price?,date_from?,date_to?,limit?) -> asq_transactions(recent), dubai_sales(sales), dubai_rentals(rentals), market_building_benchmarks_v1(benchmarks); bedrooms accepts 0/Studio, 1, 2, 3, etc.
   - omni_search(query) -> universal search across buildings, owners, leads_v2, listings, bayut, transactions, staff
3. VOICE TELEPHONY, RECORDINGS & AUDITS:
   - list_call_logs(date_preset?:today|this_week|last_7_days|last_week,date_from?,date_to?,status?,assistant_id?,phone?,broker_id?,min_duration?,has_recording?,keyword?,limit?,offset?,pagination_token?) -> vapi_call_logs (ALWAYS use for querying/filtering call logs by date, min_duration, has_recording, keyword, phone, or a single assistant_id; only use query_supabase_table when comparing 2+ assistantIds' call counts/averages; do NOT set status='completed' unless explicitly requested)
   - get_lead_call_intelligence(call_id?:UUID,lead_id?,phone?,latest?:bool,min_duration?,offset?) -> full transcript + WAV URL + matched owner profile in ONE call (use latest=true ONLY when no call_id/lead_id/phone is given!)
   - fetch_call_transcripts_batch(call_ids:UUID[],offset_chars?,max_chars_per_call?) -> batch transcripts + WAV URLs
   - search_calls_semantic_workflow(date_preset?,date_from?,date_to?,min_duration?,master_area?,property_type?,has_recording?,keyword?,limit?) -> scan call transcripts for objections/callbacks/high-intent (USE THIS ONLY for semantic/transcript workflow evaluations, NOT for simple call logs keyword/duration queries!)
   - get_voice_agent_analytics(scope?:overall|today) -> real call volume, drop/qual rates, V2 pipeline stats, today vs archive
   - get_daily_audit_report(date?:YYYY-MM-DD|latest|today|yesterday|list,category?:all|leads|drops|summary) -> official daily voice call audit report & download PDF (CALLS ONLY, never for workflows!)
4. PIPELINE V2, BAYUT ENQUIRIES, LISTINGS, TEAM & DYNAMIC QUERIES:
   - get_leads_pipeline_overview(stage?:summary|qualified|needs_human|fresh|retry_pending|exhausted|suppressed|currently_calling|scheduled,area?,listing_intent?,search?,limit?) -> master_leads_v2 & funnel views
   - search_inbound_enquiries(source?:all|enquiries|inventory|whatsapp,status?,search?,limit?) -> Bayut inbound leads (live today!), Bayut inventory, WhatsApp msgs
   - list_property_listings(status?,property_type?,limit?) | get_listing_details(identifier) | generate_ai_listing_description(property_name,community,property_type?,bedrooms?,price_aed?,features?)
   - get_company_intelligence(scope?:executive_summary|team|quality_reviews|capacity|workflow_events,search?,limit?) -> KPIs, employees, quality queue
   - list_workflows(status?) | get_workflow_health(filter?) | get_data_cleaning_metrics() | normalize_phone_number(raw_phone) | query_data_catalog(search?,status?) | navigate_dashboard(tab,filters?)
   - get_dashboard_guide(domain:login|sidebar|overview|owners|owner_360|buildings|search|workflows|data_cleaning|data_library|listing_studio|listing_detail|voice_agent|ai_agent|my_activity|support_tickets|roles|settings, user_question) -> returns step-by-step UI path & verified button/screen screenshots for HOW/WHERE questions!
   - query_supabase_table(table,select?,filters?:[{column,op:eq|neq|ilike|gt|gte|lt|lte|is|not.is,value}],or?,order_by?,limit?,count_only?) -> dynamic read-only SQL over 50+ safe tables (NEVER use for canonical_owners — ALWAYS use search_canonical_owners!)
   - execute_readonly_analytics_sql(analytical_goal) -> TIER 2 FALLBACK ONLY for custom GROUP BY, JOIN, anti-join, DATE_TRUNC, SUM/AVG/COUNT FILTER, or unmodeled tables (support_tickets_v1, asq_crm_actions_v1, scheduled_calls, v2_whatsapp_messages, suppression_list, asq_crm_quality_reviews)
5. HIGH_IMPACT (blocked by guardrail; emit ONLY if user asks to mutate CRM/listings/status/workflows — NEVER for read-only bitrix_synced filters!):
   - push_to_bitrix_crm(lead_id,assigned_agent?), update_owner_record(lead_id,...), create_property_listing(name,reference?,property_type?,prompt?,status?), update_listing_status(identifier,status), trigger_workflow_execution(workflow_name)
CATALOG;
    }
}