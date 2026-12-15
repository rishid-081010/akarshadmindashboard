<?php
// ai_agent/GuideRegistry.php
// Domain-scoped registry of verified dashboard screenshots with detailed descriptions (Supabase Storage: dashboard-guide).

class GuideRegistry {
    public static function getDomains(): array {
        return [
    'login' => [
        'title' => "Login Screen",
        'path' => "/ (unauthenticated)",
        'summary' => "Sign in with email and password.",
        'screenshots' => [
            [
                'slug' => "00_login__full",
                'type' => "full_view",
                'label' => "Dashboard Login Page",
                'desc' => "Full-screen view of Login Screen (/ (unauthenticated)). Use this reference to orient users to the overall layout, navigation controls, cards, and action areas of Login Screen.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/00_login__full.png"
            ],
            [
                'slug' => "00_login__ctrl_name_asquared_ae",
                'type' => "control",
                'label' => "name@asquared.ae",
                'desc' => "Text input field \"name@asquared.ae\" inside Login Screen (/ (unauthenticated)). Type here to enter \"name@asquared.ae\" or filter matching records.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/00_login__ctrl_name_asquared_ae.png"
            ],
            [
                'slug' => "00_login__ctrl_item",
                'type' => "control",
                'label' => "••••••••••••",
                'desc' => "Text input field \"••••••••••••\" inside Login Screen (/ (unauthenticated)). Type here to enter \"••••••••••••\" or filter matching records.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/00_login__ctrl_item.png"
            ],
            [
                'slug' => "00_login__ctrl_sign_in",
                'type' => "control",
                'label' => "SIGN IN →",
                'desc' => "Interactive \"SIGN IN →\" button/control inside Login Screen (/ (unauthenticated)). Used to trigger \"SIGN IN →\" within Login Screen.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/00_login__ctrl_sign_in.png"
            ]
        ]
    ],
    'sidebar' => [
        'title' => "Main Left Sidebar Navigation",
        'path' => "Left Sidebar (always visible)",
        'summary' => "Switch between Portfolio, Operations, Admin tabs, Raise a Ticket, and Sign Out.",
        'screenshots' => [
            [
                'slug' => "01_sidebar__full",
                'type' => "full_view",
                'label' => "Main Left Sidebar Navigation",
                'desc' => "Full-screen view of Main Left Sidebar Navigation (Left Sidebar (always visible)). Use this reference to orient users to the overall layout, navigation controls, cards, and action areas of Main Left Sidebar Navigation.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/01_sidebar__full.png"
            ],
            [
                'slug' => "01_sidebar__ctrl_overview",
                'type' => "control",
                'label' => "Overview",
                'desc' => "Left sidebar navigation item \"Overview\" under Main Left Sidebar Navigation. Clicking this button switches the main workspace directly to the Overview module.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/01_sidebar__ctrl_overview.png"
            ],
            [
                'slug' => "01_sidebar__ctrl_owners_data",
                'type' => "control",
                'label' => "Owners Data",
                'desc' => "Left sidebar navigation item \"Owners Data\" under Main Left Sidebar Navigation. Clicking this button switches the main workspace directly to the Owners Data module.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/01_sidebar__ctrl_owners_data.png"
            ],
            [
                'slug' => "01_sidebar__ctrl_buildings",
                'type' => "control",
                'label' => "Buildings",
                'desc' => "Left sidebar navigation item \"Buildings\" under Main Left Sidebar Navigation. Clicking this button switches the main workspace directly to the Buildings module.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/01_sidebar__ctrl_buildings.png"
            ],
            [
                'slug' => "01_sidebar__ctrl_search_engine",
                'type' => "control",
                'label' => "Search Engine",
                'desc' => "Left sidebar navigation item \"Search Engine\" under Main Left Sidebar Navigation. Clicking this button switches the main workspace directly to the Search Engine module.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/01_sidebar__ctrl_search_engine.png"
            ],
            [
                'slug' => "01_sidebar__ctrl_transactions",
                'type' => "control",
                'label' => "Transactions",
                'desc' => "Left sidebar navigation item \"Transactions\" under Main Left Sidebar Navigation. Clicking this button switches the main workspace directly to the Transactions module.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/01_sidebar__ctrl_transactions.png"
            ],
            [
                'slug' => "01_sidebar__ctrl_workflows",
                'type' => "control",
                'label' => "Workflows",
                'desc' => "Left sidebar navigation item \"Workflows\" under Main Left Sidebar Navigation. Clicking this button switches the main workspace directly to the Workflows module.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/01_sidebar__ctrl_workflows.png"
            ],
            [
                'slug' => "01_sidebar__ctrl_data_cleaning",
                'type' => "control",
                'label' => "Data Cleaning",
                'desc' => "Left sidebar navigation item \"Data Cleaning\" under Main Left Sidebar Navigation. Clicking this button switches the main workspace directly to the Data Cleaning module.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/01_sidebar__ctrl_data_cleaning.png"
            ],
            [
                'slug' => "01_sidebar__ctrl_listing_studio",
                'type' => "control",
                'label' => "Listing Studio",
                'desc' => "Left sidebar navigation item \"Listing Studio\" under Main Left Sidebar Navigation. Clicking this button switches the main workspace directly to the Listing Studio module.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/01_sidebar__ctrl_listing_studio.png"
            ],
            [
                'slug' => "01_sidebar__ctrl_voice_agent_centre",
                'type' => "control",
                'label' => "Voice Agent Centre",
                'desc' => "Left sidebar navigation item \"Voice Agent Centre\" under Main Left Sidebar Navigation. Clicking this button switches the main workspace directly to the Voice Agent Centre module.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/01_sidebar__ctrl_voice_agent_centre.png"
            ],
            [
                'slug' => "01_sidebar__ctrl_ai_agent",
                'type' => "control",
                'label' => "AI Agent",
                'desc' => "Left sidebar navigation item \"AI Agent\" under Main Left Sidebar Navigation. Clicking this button switches the main workspace directly to the AI Agent module.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/01_sidebar__ctrl_ai_agent.png"
            ],
            [
                'slug' => "01_sidebar__ctrl_my_activity",
                'type' => "control",
                'label' => "My Activity",
                'desc' => "Left sidebar navigation item \"My Activity\" under Main Left Sidebar Navigation. Clicking this button switches the main workspace directly to the My Activity module.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/01_sidebar__ctrl_my_activity.png"
            ],
            [
                'slug' => "01_sidebar__ctrl_support_tickets",
                'type' => "control",
                'label' => "Support Tickets",
                'desc' => "Left sidebar navigation item \"Support Tickets\" under Main Left Sidebar Navigation. Clicking this button switches the main workspace directly to the Support Tickets module.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/01_sidebar__ctrl_support_tickets.png"
            ],
            [
                'slug' => "01_sidebar__ctrl_roles",
                'type' => "control",
                'label' => "Roles",
                'desc' => "Left sidebar navigation item \"Roles\" under Main Left Sidebar Navigation. Clicking this button switches the main workspace directly to the Roles module.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/01_sidebar__ctrl_roles.png"
            ],
            [
                'slug' => "01_sidebar__ctrl_account_settings",
                'type' => "control",
                'label' => "Account & Settings",
                'desc' => "Left sidebar navigation item \"Account & Settings\" under Main Left Sidebar Navigation. Clicking this button switches the main workspace directly to the Account & Settings module.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/01_sidebar__ctrl_account_settings.png"
            ],
            [
                'slug' => "01_sidebar__ctrl_raise_a_ticket",
                'type' => "control",
                'label' => "Raise a Ticket",
                'desc' => "Sidebar footer \"Raise a Ticket\" button (always visible at the bottom-left). Clicking it opens the Raise a Support Ticket modal from any page in the dashboard.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/01_sidebar__ctrl_raise_a_ticket.png"
            ],
            [
                'slug' => "01_sidebar__ctrl_sign_out",
                'type' => "control",
                'label' => "Sign Out",
                'desc' => "Sidebar footer Sign Out icon button next to the logged-in user's name. Logs the current user out of the dashboard session.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/01_sidebar__ctrl_sign_out.png"
            ]
        ]
    ],
    'overview' => [
        'title' => "Overview Dashboard",
        'path' => "Portfolio -> Overview (/overview)",
        'summary' => "Executive KPI cards (Voice Calls, Live Listings, Support Tickets, DLD Transactions), Immediate Action Required callbacks, Support Inbox Queue, Team & Roles, Listings Studio, Voice Agents, Workflows, and Refresh button.",
        'screenshots' => [
            [
                'slug' => "02_overview__full",
                'type' => "full_view",
                'label' => "Overview Dashboard (KPIs, Immediate Action, Support Queue, Modules)",
                'desc' => "Full-screen view of Overview Dashboard (Portfolio -> Overview (/overview)). Use this reference to orient users to the overall layout, navigation controls, cards, and action areas of Overview Dashboard.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/02_overview__full.png"
            ],
            [
                'slug' => "02_overview__ctrl_refresh",
                'type' => "control",
                'label' => "Refresh",
                'desc' => "\"Refresh\" button in Overview Dashboard (Portfolio -> Overview (/overview)). Re-fetches live data from Supabase/APIs to update the displayed metrics and tables.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/02_overview__ctrl_refresh.png"
            ],
            [
                'slug' => "02_overview__ctrl_voice_calls_total_calls_0_total_cost_0_00_cost_c",
                'type' => "control",
                'label' => "Voice Calls Total Calls 0 Total Cost $0.00 Cost / Call $0.000",
                'desc' => "Interactive \"Voice Calls Total Calls 0 Total Cost $0.00 Cost / Call $0.000\" button/control inside Overview Dashboard (Portfolio -> Overview (/overview)). Used to trigger \"Voice Calls Total Calls 0 Total Cost $0.00 Cost / Call $0.000\" within Overview Dashboard.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/02_overview__ctrl_voice_calls_total_calls_0_total_cost_0_00_cost_c.png"
            ],
            [
                'slug' => "02_overview__ctrl_live_listings",
                'type' => "control",
                'label' => "Live Listings",
                'desc' => "Navigation link \"Live Listings\" inside Overview Dashboard (Portfolio -> Overview (/overview)). Clicking opens the corresponding view or external tool.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/02_overview__ctrl_live_listings.png"
            ],
            [
                'slug' => "02_overview__ctrl_support_tickets_total_0_resolved_0_unresolved_0",
                'type' => "control",
                'label' => "Support Tickets Total 0 Resolved 0 Unresolved 0",
                'desc' => "Interactive \"Support Tickets Total 0 Resolved 0 Unresolved 0\" button/control inside Overview Dashboard (Portfolio -> Overview (/overview)). Used to trigger \"Support Tickets Total 0 Resolved 0 Unresolved 0\" within Overview Dashboard.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/02_overview__ctrl_support_tickets_total_0_resolved_0_unresolved_0.png"
            ],
            [
                'slug' => "02_overview__ctrl_dld_transactions_dubai_land_department_market_hi",
                'type' => "control",
                'label' => "DLD Transactions Dubai Land Department market & historical sales analytics.",
                'desc' => "Navigation link \"DLD Transactions Dubai Land Department market & historical sales analytics.\" inside Overview Dashboard (Portfolio -> Overview (/overview)). Clicking opens the corresponding view or external tool.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/02_overview__ctrl_dld_transactions_dubai_land_department_market_hi.png"
            ],
            [
                'slug' => "02_overview__ctrl_view_all_6",
                'type' => "control",
                'label' => "View all (6)",
                'desc' => "Interactive \"View all (6)\" button/control inside Overview Dashboard (Portfolio -> Overview (/overview)). Used to trigger \"View all (6)\" within Overview Dashboard.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/02_overview__ctrl_view_all_6.png"
            ],
            [
                'slug' => "02_overview__ctrl_whatsapp",
                'type' => "control",
                'label' => "WhatsApp",
                'desc' => "\"WhatsApp\" quick-action button in Overview Dashboard (Portfolio -> Overview (/overview)). Opens or initiates a WhatsApp follow-up with the selected owner/lead.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/02_overview__ctrl_whatsapp.png"
            ],
            [
                'slug' => "02_overview__ctrl_call",
                'type' => "control",
                'label' => "Call",
                'desc' => "\"Call\" action button in Overview Dashboard (Portfolio -> Overview (/overview)). Initiates or views outbound call details for the selected lead/owner.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/02_overview__ctrl_call.png"
            ],
            [
                'slug' => "02_overview__ctrl_done",
                'type' => "control",
                'label' => "Done",
                'desc' => "\"Done\" action button on an Immediate Action Required card in Overview (Portfolio -> Overview (/overview)). Marks the callback/follow-up item as handled.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/02_overview__ctrl_done.png"
            ],
            [
                'slug' => "02_overview__ctrl_raise",
                'type' => "control",
                'label' => "Raise",
                'desc' => "Interactive \"Raise\" button/control inside Overview Dashboard (Portfolio -> Overview (/overview)). Used to trigger \"Raise\" within Overview Dashboard.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/02_overview__ctrl_raise.png"
            ],
            [
                'slug' => "02_overview__ctrl_inbox",
                'type' => "control",
                'label' => "Inbox",
                'desc' => "Interactive \"Inbox\" button/control inside Overview Dashboard (Portfolio -> Overview (/overview)). Used to trigger \"Inbox\" within Overview Dashboard.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/02_overview__ctrl_inbox.png"
            ],
            [
                'slug' => "02_overview__ctrl_roles",
                'type' => "control",
                'label' => "Roles",
                'desc' => "Interactive \"Roles\" button/control inside Overview Dashboard (Portfolio -> Overview (/overview)). Used to trigger \"Roles\" within Overview Dashboard.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/02_overview__ctrl_roles.png"
            ],
            [
                'slug' => "02_overview__ctrl_studio",
                'type' => "control",
                'label' => "Studio",
                'desc' => "Interactive \"Studio\" button/control inside Overview Dashboard (Portfolio -> Overview (/overview)). Used to trigger \"Studio\" within Overview Dashboard.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/02_overview__ctrl_studio.png"
            ]
        ]
    ],
    'owners' => [
        'title' => "Owners Data & Owner 360",
        'path' => "Portfolio -> Owners Data (/owners)",
        'summary' => "Search owners, toggle View, Export CSV, open Filters dropdown (In CRM, Unpopulated, Multi-Property), Sort, Pagination, and click any owner row to open Owner 360.",
        'screenshots' => [
            [
                'slug' => "03_owners__full",
                'type' => "full_view",
                'label' => "Owners Data Directory",
                'desc' => "Full-screen view of Owners Data Directory (Portfolio -> Owners Data (/owners)). Use this reference to orient users to the overall layout, navigation controls, cards, and action areas of Owners Data Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03_owners__full.png"
            ],
            [
                'slug' => "03b_owners_filters__full",
                'type' => "full_view",
                'label' => "Owners Data Filters Dropdown",
                'desc' => "Full-screen view of Owners Data Filters Dropdown (Portfolio -> Owners Data (/owners)). Use this reference to orient users to the overall layout, navigation controls, cards, and action areas of Owners Data Filters Dropdown.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03b_owners_filters__full.png"
            ],
            [
                'slug' => "03c_owner_360__full",
                'type' => "full_view",
                'label' => "Owner 360 Intelligence View",
                'desc' => "Full-screen view of Owner 360 Intelligence View (Portfolio -> Owners Data (/owners)). Use this reference to orient users to the overall layout, navigation controls, cards, and action areas of Owner 360 Intelligence View.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03c_owner_360__full.png"
            ],
            [
                'slug' => "03_owners__ctrl_search_by_owner_name_phone_number_building_unit_",
                'type' => "control",
                'label' => "Search by owner name, phone number, building, unit, or Lead ID...",
                'desc' => "Text input field \"Search by owner name, phone number, building, unit, or Lead ID...\" inside Owners Data Directory (Portfolio -> Owners Data (/owners)). Type here to enter \"Search by owner name, phone number, building, unit, or Lead ID...\" or filter matching records.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03_owners__ctrl_search_by_owner_name_phone_number_building_unit_.png"
            ],
            [
                'slug' => "03_owners__ctrl_list_table_view",
                'type' => "control",
                'label' => "List (Table) View",
                'desc' => "Interactive \"List (Table) View\" button/control inside Owners Data Directory (Portfolio -> Owners Data (/owners)). Used to trigger \"List (Table) View\" within Owners Data Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03_owners__ctrl_list_table_view.png"
            ],
            [
                'slug' => "03_owners__ctrl_grid_cards_view",
                'type' => "control",
                'label' => "Grid (Cards) View",
                'desc' => "Interactive \"Grid (Cards) View\" button/control inside Owners Data Directory (Portfolio -> Owners Data (/owners)). Used to trigger \"Grid (Cards) View\" within Owners Data Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03_owners__ctrl_grid_cards_view.png"
            ],
            [
                'slug' => "03_owners__ctrl_export_csv",
                'type' => "control",
                'label' => "Export CSV",
                'desc' => "\"Export CSV\" button in Owners Data Directory (Portfolio -> Owners Data (/owners)). Exports the currently filtered records from Owners Data Directory into a downloadable CSV spreadsheet.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03_owners__ctrl_export_csv.png"
            ],
            [
                'slug' => "03_owners__ctrl_in_crm",
                'type' => "control",
                'label' => "In CRM",
                'desc' => "Interactive \"In CRM\" button/control inside Owners Data Directory (Portfolio -> Owners Data (/owners)). Used to trigger \"In CRM\" within Owners Data Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03_owners__ctrl_in_crm.png"
            ],
            [
                'slug' => "03_owners__ctrl_multi_property",
                'type' => "control",
                'label' => "Multi-Property",
                'desc' => "Interactive \"Multi-Property\" button/control inside Owners Data Directory (Portfolio -> Owners Data (/owners)). Used to trigger \"Multi-Property\" within Owners Data Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03_owners__ctrl_multi_property.png"
            ],
            [
                'slug' => "03_owners__ctrl_filters",
                'type' => "control",
                'label' => "Filters",
                'desc' => "\"Filters\" filter control in Owners Data Directory (Portfolio -> Owners Data (/owners)). Opens or toggles filtering options to narrow down displayed records by status, CRM sync, or category.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03_owners__ctrl_filters.png"
            ],
            [
                'slug' => "03_owners__ctrl_most_properties_portfolio_name_a_z_name_z_a_pric",
                'type' => "control",
                'label' => "Most Properties (Portfolio) Name A–Z Name Z–A Price: High to Low Price: Low to H",
                'desc' => "Dropdown selector \"Most Properties (Portfolio) Name A–Z Name Z–A Price: High to Low Price: Low to H\" inside Owners Data Directory (Portfolio -> Owners Data (/owners)). Click to choose an option for \"Most Properties (Portfolio) Name A–Z Name Z–A Price: High to Low Price: Low to H\".",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03_owners__ctrl_most_properties_portfolio_name_a_z_name_z_a_pric.png"
            ],
            [
                'slug' => "03_owners__ctrl_chat_on_whatsapp",
                'type' => "control",
                'label' => "Chat on WhatsApp",
                'desc' => "\"WhatsApp\" quick-action button in Owners Data Directory (Portfolio -> Owners Data (/owners)). Opens or initiates a WhatsApp follow-up with the selected owner/lead.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03_owners__ctrl_chat_on_whatsapp.png"
            ],
            [
                'slug' => "03_owners__ctrl_al_abbar_park_residences",
                'type' => "control",
                'label' => "Al Abbar Park Residences",
                'desc' => "Interactive \"Al Abbar Park Residences\" button/control inside Owners Data Directory (Portfolio -> Owners Data (/owners)). Used to trigger \"Al Abbar Park Residences\" within Owners Data Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03_owners__ctrl_al_abbar_park_residences.png"
            ],
            [
                'slug' => "03_owners__ctrl_al_yelayiss_1",
                'type' => "control",
                'label' => "Al Yelayiss 1",
                'desc' => "Interactive \"Al Yelayiss 1\" button/control inside Owners Data Directory (Portfolio -> Owners Data (/owners)). Used to trigger \"Al Yelayiss 1\" within Owners Data Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03_owners__ctrl_al_yelayiss_1.png"
            ],
            [
                'slug' => "03_owners__ctrl_azizi_star",
                'type' => "control",
                'label' => "AZIZI STAR",
                'desc' => "Interactive \"AZIZI STAR\" button/control inside Owners Data Directory (Portfolio -> Owners Data (/owners)). Used to trigger \"AZIZI STAR\" within Owners Data Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03_owners__ctrl_azizi_star.png"
            ],
            [
                'slug' => "03_owners__ctrl_al_khawaneej_first",
                'type' => "control",
                'label' => "Al Khawaneej First",
                'desc' => "Interactive \"Al Khawaneej First\" button/control inside Owners Data Directory (Portfolio -> Owners Data (/owners)). Used to trigger \"Al Khawaneej First\" within Owners Data Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03_owners__ctrl_al_khawaneej_first.png"
            ],
            [
                'slug' => "03_owners__ctrl_damac_hills_golf_vita_b",
                'type' => "control",
                'label' => "DAMAC HILLS - GOLF VITA - B",
                'desc' => "Interactive \"DAMAC HILLS - GOLF VITA - B\" button/control inside Owners Data Directory (Portfolio -> Owners Data (/owners)). Used to trigger \"DAMAC HILLS - GOLF VITA - B\" within Owners Data Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03_owners__ctrl_damac_hills_golf_vita_b.png"
            ],
            [
                'slug' => "03_owners__ctrl_the_skyscraper",
                'type' => "control",
                'label' => "THE SKYSCRAPER",
                'desc' => "Interactive \"THE SKYSCRAPER\" button/control inside Owners Data Directory (Portfolio -> Owners Data (/owners)). Used to trigger \"THE SKYSCRAPER\" within Owners Data Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03_owners__ctrl_the_skyscraper.png"
            ],
            [
                'slug' => "03_owners__ctrl_miraclz_tower",
                'type' => "control",
                'label' => "MIRACLZ TOWER",
                'desc' => "Interactive \"MIRACLZ TOWER\" button/control inside Owners Data Directory (Portfolio -> Owners Data (/owners)). Used to trigger \"MIRACLZ TOWER\" within Owners Data Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03_owners__ctrl_miraclz_tower.png"
            ],
            [
                'slug' => "03_owners__ctrl_dubai_south_business_park_b4",
                'type' => "control",
                'label' => "DUBAI SOUTH BUSINESS PARK B4",
                'desc' => "Interactive \"DUBAI SOUTH BUSINESS PARK B4\" button/control inside Owners Data Directory (Portfolio -> Owners Data (/owners)). Used to trigger \"DUBAI SOUTH BUSINESS PARK B4\" within Owners Data Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03_owners__ctrl_dubai_south_business_park_b4.png"
            ],
            [
                'slug' => "03_owners__ctrl_previous",
                'type' => "control",
                'label' => "Previous",
                'desc' => "Interactive \"Previous\" button/control inside Owners Data Directory (Portfolio -> Owners Data (/owners)). Used to trigger \"Previous\" within Owners Data Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03_owners__ctrl_previous.png"
            ],
            [
                'slug' => "03_owners__ctrl_1",
                'type' => "control",
                'label' => "1",
                'desc' => "Interactive \"1\" button/control inside Owners Data Directory (Portfolio -> Owners Data (/owners)). Used to trigger \"1\" within Owners Data Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03_owners__ctrl_1.png"
            ],
            [
                'slug' => "03_owners__ctrl_3",
                'type' => "control",
                'label' => "3",
                'desc' => "Interactive \"3\" button/control inside Owners Data Directory (Portfolio -> Owners Data (/owners)). Used to trigger \"3\" within Owners Data Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03_owners__ctrl_3.png"
            ],
            [
                'slug' => "03_owners__ctrl_4",
                'type' => "control",
                'label' => "4",
                'desc' => "Interactive \"4\" button/control inside Owners Data Directory (Portfolio -> Owners Data (/owners)). Used to trigger \"4\" within Owners Data Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03_owners__ctrl_4.png"
            ],
            [
                'slug' => "03_owners__ctrl_5",
                'type' => "control",
                'label' => "5",
                'desc' => "Interactive \"5\" button/control inside Owners Data Directory (Portfolio -> Owners Data (/owners)). Used to trigger \"5\" within Owners Data Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03_owners__ctrl_5.png"
            ],
            [
                'slug' => "03_owners__ctrl_20_098",
                'type' => "control",
                'label' => "20,098",
                'desc' => "Interactive \"20,098\" button/control inside Owners Data Directory (Portfolio -> Owners Data (/owners)). Used to trigger \"20,098\" within Owners Data Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03_owners__ctrl_20_098.png"
            ],
            [
                'slug' => "03_owners__ctrl_next",
                'type' => "control",
                'label' => "Next",
                'desc' => "Interactive \"Next\" button/control inside Owners Data Directory (Portfolio -> Owners Data (/owners)). Used to trigger \"Next\" within Owners Data Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03_owners__ctrl_next.png"
            ],
            [
                'slug' => "03_owners__ctrl_page",
                'type' => "control",
                'label' => "Page #",
                'desc' => "Text input field \"Page #\" inside Owners Data Directory (Portfolio -> Owners Data (/owners)). Type here to enter \"Page #\" or filter matching records.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03_owners__ctrl_page.png"
            ],
            [
                'slug' => "03_owners__ctrl_go",
                'type' => "control",
                'label' => "Go",
                'desc' => "Interactive \"Go\" button/control inside Owners Data Directory (Portfolio -> Owners Data (/owners)). Used to trigger \"Go\" within Owners Data Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03_owners__ctrl_go.png"
            ],
            [
                'slug' => "03b_owners_filters__ctrl_search_by_owner_name_phone_number_building_unit_",
                'type' => "control",
                'label' => "Search by owner name, phone number, building, unit, or Lead ID...",
                'desc' => "Text input field \"Search by owner name, phone number, building, unit, or Lead ID...\" inside Owners Data Filters Dropdown (Portfolio -> Owners Data (/owners)). Type here to enter \"Search by owner name, phone number, building, unit, or Lead ID...\" or filter matching records.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03b_owners_filters__ctrl_search_by_owner_name_phone_number_building_unit_.png"
            ],
            [
                'slug' => "03b_owners_filters__ctrl_list_table_view",
                'type' => "control",
                'label' => "List (Table) View",
                'desc' => "Interactive \"List (Table) View\" button/control inside Owners Data Filters Dropdown (Portfolio -> Owners Data (/owners)). Used to trigger \"List (Table) View\" within Owners Data Filters Dropdown.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03b_owners_filters__ctrl_list_table_view.png"
            ],
            [
                'slug' => "03b_owners_filters__ctrl_grid_cards_view",
                'type' => "control",
                'label' => "Grid (Cards) View",
                'desc' => "Interactive \"Grid (Cards) View\" button/control inside Owners Data Filters Dropdown (Portfolio -> Owners Data (/owners)). Used to trigger \"Grid (Cards) View\" within Owners Data Filters Dropdown.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03b_owners_filters__ctrl_grid_cards_view.png"
            ],
            [
                'slug' => "03b_owners_filters__ctrl_export_csv",
                'type' => "control",
                'label' => "Export CSV",
                'desc' => "\"Export CSV\" button in Owners Data Filters Dropdown (Portfolio -> Owners Data (/owners)). Exports the currently filtered records from Owners Data Filters Dropdown into a downloadable CSV spreadsheet.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03b_owners_filters__ctrl_export_csv.png"
            ],
            [
                'slug' => "03b_owners_filters__ctrl_in_crm",
                'type' => "control",
                'label' => "In CRM",
                'desc' => "Interactive \"In CRM\" button/control inside Owners Data Filters Dropdown (Portfolio -> Owners Data (/owners)). Used to trigger \"In CRM\" within Owners Data Filters Dropdown.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03b_owners_filters__ctrl_in_crm.png"
            ],
            [
                'slug' => "03b_owners_filters__ctrl_multi_property",
                'type' => "control",
                'label' => "Multi-Property",
                'desc' => "Interactive \"Multi-Property\" button/control inside Owners Data Filters Dropdown (Portfolio -> Owners Data (/owners)). Used to trigger \"Multi-Property\" within Owners Data Filters Dropdown.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03b_owners_filters__ctrl_multi_property.png"
            ],
            [
                'slug' => "03b_owners_filters__ctrl_filters",
                'type' => "control",
                'label' => "Filters",
                'desc' => "\"Filters\" filter control in Owners Data Filters Dropdown (Portfolio -> Owners Data (/owners)). Opens or toggles filtering options to narrow down displayed records by status, CRM sync, or category.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03b_owners_filters__ctrl_filters.png"
            ],
            [
                'slug' => "03b_owners_filters__ctrl_most_properties_portfolio_name_a_z_name_z_a_pric",
                'type' => "control",
                'label' => "Most Properties (Portfolio) Name A–Z Name Z–A Price: High to Low Price: Low to H",
                'desc' => "Dropdown selector \"Most Properties (Portfolio) Name A–Z Name Z–A Price: High to Low Price: Low to H\" inside Owners Data Filters Dropdown (Portfolio -> Owners Data (/owners)). Click to choose an option for \"Most Properties (Portfolio) Name A–Z Name Z–A Price: High to Low Price: Low to H\".",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03b_owners_filters__ctrl_most_properties_portfolio_name_a_z_name_z_a_pric.png"
            ],
            [
                'slug' => "03b_owners_filters__ctrl_any_flat_unit_residential_villa_land_commercial_",
                'type' => "control",
                'label' => "Any Flat Unit Residential Villa Land Commercial Office Building Hotel Apartment ",
                'desc' => "Dropdown selector \"Any Flat Unit Residential Villa Land Commercial Office Building Hotel Apartment \" inside Owners Data Filters Dropdown (Portfolio -> Owners Data (/owners)). Click to choose an option for \"Any Flat Unit Residential Villa Land Commercial Office Building Hotel Apartment \".",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03b_owners_filters__ctrl_any_flat_unit_residential_villa_land_commercial_.png"
            ],
            [
                'slug' => "03b_owners_filters__ctrl_any_0_studio_1_bedroom_2_bedrooms_3_bedrooms_4_b",
                'type' => "control",
                'label' => "Any 0 (Studio) 1 Bedroom 2 Bedrooms 3 Bedrooms 4 Bedrooms 5+ Bedrooms",
                'desc' => "Dropdown selector \"Any 0 (Studio) 1 Bedroom 2 Bedrooms 3 Bedrooms 4 Bedrooms 5+ Bedrooms\" inside Owners Data Filters Dropdown (Portfolio -> Owners Data (/owners)). Click to choose an option for \"Any 0 (Studio) 1 Bedroom 2 Bedrooms 3 Bedrooms 4 Bedrooms 5+ Bedrooms\".",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03b_owners_filters__ctrl_any_0_studio_1_bedroom_2_bedrooms_3_bedrooms_4_b.png"
            ],
            [
                'slug' => "03b_owners_filters__ctrl_any_unassigned_melanie_simsiman_akarsh_arora_nid",
                'type' => "control",
                'label' => "Any Unassigned Melanie Simsiman Akarsh Arora NIDAF KHAN Humesh Gurung",
                'desc' => "Dropdown selector \"Any Unassigned Melanie Simsiman Akarsh Arora NIDAF KHAN Humesh Gurung\" inside Owners Data Filters Dropdown (Portfolio -> Owners Data (/owners)). Click to choose an option for \"Any Unassigned Melanie Simsiman Akarsh Arora NIDAF KHAN Humesh Gurung\".",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03b_owners_filters__ctrl_any_unassigned_melanie_simsiman_akarsh_arora_nid.png"
            ],
            [
                'slug' => "03b_owners_filters__ctrl_any_yes_no",
                'type' => "control",
                'label' => "Any Yes No",
                'desc' => "Dropdown selector \"Any Yes No\" inside Owners Data Filters Dropdown (Portfolio -> Owners Data (/owners)). Click to choose an option for \"Any Yes No\".",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03b_owners_filters__ctrl_any_yes_no.png"
            ],
            [
                'slug' => "03b_owners_filters__ctrl_any_confirmed_owner_buyer_tenant_unknown_classif",
                'type' => "control",
                'label' => "Any Confirmed Owner Buyer Tenant Unknown Classification",
                'desc' => "Dropdown selector \"Any Confirmed Owner Buyer Tenant Unknown Classification\" inside Owners Data Filters Dropdown (Portfolio -> Owners Data (/owners)). Click to choose an option for \"Any Confirmed Owner Buyer Tenant Unknown Classification\".",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03b_owners_filters__ctrl_any_confirmed_owner_buyer_tenant_unknown_classif.png"
            ],
            [
                'slug' => "03b_owners_filters__ctrl_any_size_single_unit_1_property_multi_unit_2_pro",
                'type' => "control",
                'label' => "Any Size Single Unit (1 Property) Multi-Unit (2+ Properties) VIP Portfolio (5+ P",
                'desc' => "Dropdown selector \"Any Size Single Unit (1 Property) Multi-Unit (2+ Properties) VIP Portfolio (5+ P\" inside Owners Data Filters Dropdown (Portfolio -> Owners Data (/owners)). Click to choose an option for \"Any Size Single Unit (1 Property) Multi-Unit (2+ Properties) VIP Portfolio (5+ P\".",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/03b_owners_filters__ctrl_any_size_single_unit_1_property_multi_unit_2_pro.png"
            ]
        ]
    ],
    'buildings' => [
        'title' => "Buildings Directory & Building 360",
        'path' => "Portfolio -> Buildings (/buildings)",
        'summary' => "Search Dubai buildings, filter by area/category, and click any building row to inspect Building 360 dossier, DLD benchmarks, and owner roster.",
        'screenshots' => [
            [
                'slug' => "04_buildings__full",
                'type' => "full_view",
                'label' => "Buildings Directory",
                'desc' => "Full-screen view of Buildings Directory (Portfolio -> Buildings (/buildings)). Use this reference to orient users to the overall layout, navigation controls, cards, and action areas of Buildings Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/04_buildings__full.png"
            ],
            [
                'slug' => "04_buildings__ctrl_towers_buildings",
                'type' => "control",
                'label' => "Towers & Buildings",
                'desc' => "Interactive \"Towers & Buildings\" button/control inside Buildings Directory (Portfolio -> Buildings (/buildings)). Used to trigger \"Towers & Buildings\" within Buildings Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/04_buildings__ctrl_towers_buildings.png"
            ],
            [
                'slug' => "04_buildings__ctrl_communities_districts",
                'type' => "control",
                'label' => "Communities & Districts",
                'desc' => "Interactive \"Communities & Districts\" button/control inside Buildings Directory (Portfolio -> Buildings (/buildings)). Used to trigger \"Communities & Districts\" within Buildings Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/04_buildings__ctrl_communities_districts.png"
            ],
            [
                'slug' => "04_buildings__ctrl_plots_standalone_villas",
                'type' => "control",
                'label' => "Plots & Standalone Villas",
                'desc' => "Interactive \"Plots & Standalone Villas\" button/control inside Buildings Directory (Portfolio -> Buildings (/buildings)). Used to trigger \"Plots & Standalone Villas\" within Buildings Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/04_buildings__ctrl_plots_standalone_villas.png"
            ],
            [
                'slug' => "04_buildings__ctrl_search_tower_building_name_or_area",
                'type' => "control",
                'label' => "Search tower, building name, or area...",
                'desc' => "Text input field \"Search tower, building name, or area...\" inside Buildings Directory (Portfolio -> Buildings (/buildings)). Type here to enter \"Search tower, building name, or area...\" or filter matching records.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/04_buildings__ctrl_search_tower_building_name_or_area.png"
            ],
            [
                'slug' => "04_buildings__ctrl_most_owners_most_units_phone_coverage_median_dld",
                'type' => "control",
                'label' => "Most Owners Most Units Phone Coverage Median DLD PSF Name (A-Z)",
                'desc' => "Dropdown selector \"Most Owners Most Units Phone Coverage Median DLD PSF Name (A-Z)\" inside Buildings Directory (Portfolio -> Buildings (/buildings)). Click to choose an option for \"Most Owners Most Units Phone Coverage Median DLD PSF Name (A-Z)\".",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/04_buildings__ctrl_most_owners_most_units_phone_coverage_median_dld.png"
            ],
            [
                'slug' => "04_buildings__ctrl_refresh_buildings_data",
                'type' => "control",
                'label' => "Refresh buildings data",
                'desc' => "\"Refresh buildings data\" button in Buildings Directory (Portfolio -> Buildings (/buildings)). Re-fetches live data from Supabase/APIs to update the displayed metrics and tables.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/04_buildings__ctrl_refresh_buildings_data.png"
            ]
        ]
    ],
    'search' => [
        'title' => "Universal Search Engine (OmniSearch)",
        'path' => "Portfolio -> Search Engine (/search)",
        'summary' => "Global cross-entity search across owners, phones, units, buildings, listings, and DLD transactions.",
        'screenshots' => [
            [
                'slug' => "05_search__full",
                'type' => "full_view",
                'label' => "Universal Search Engine (OmniSearch)",
                'desc' => "Full-screen view of Universal Search Engine (OmniSearch) (Portfolio -> Search Engine (/search)). Use this reference to orient users to the overall layout, navigation controls, cards, and action areas of Universal Search Engine (OmniSearch).",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/05_search__full.png"
            ],
            [
                'slug' => "05_search__ctrl_search_anything_investor_tower_community_phone_e",
                'type' => "control",
                'label' => "Search anything: investor, tower, community, phone, Emirates ID, or CRM ID...",
                'desc' => "Text input field \"Search anything: investor, tower, community, phone, Emirates ID, or CRM ID...\" inside Universal Search Engine (OmniSearch) (Portfolio -> Search Engine (/search)). Type here to enter \"Search anything: investor, tower, community, phone, Emirates ID, or CRM ID...\" or filter matching records.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/05_search__ctrl_search_anything_investor_tower_community_phone_e.png"
            ],
            [
                'slug' => "05_search__ctrl_search",
                'type' => "control",
                'label' => "Search",
                'desc' => "Interactive \"Search\" button/control inside Universal Search Engine (OmniSearch) (Portfolio -> Search Engine (/search)). Used to trigger \"Search\" within Universal Search Engine (OmniSearch).",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/05_search__ctrl_search.png"
            ],
            [
                'slug' => "05_search__ctrl_all",
                'type' => "control",
                'label' => "All",
                'desc' => "Interactive \"All\" button/control inside Universal Search Engine (OmniSearch) (Portfolio -> Search Engine (/search)). Used to trigger \"All\" within Universal Search Engine (OmniSearch).",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/05_search__ctrl_all.png"
            ],
            [
                'slug' => "05_search__ctrl_owners",
                'type' => "control",
                'label' => "Owners",
                'desc' => "Interactive \"Owners\" button/control inside Universal Search Engine (OmniSearch) (Portfolio -> Search Engine (/search)). Used to trigger \"Owners\" within Universal Search Engine (OmniSearch).",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/05_search__ctrl_owners.png"
            ],
            [
                'slug' => "05_search__ctrl_buildings",
                'type' => "control",
                'label' => "Buildings",
                'desc' => "Interactive \"Buildings\" button/control inside Universal Search Engine (OmniSearch) (Portfolio -> Search Engine (/search)). Used to trigger \"Buildings\" within Universal Search Engine (OmniSearch).",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/05_search__ctrl_buildings.png"
            ],
            [
                'slug' => "05_search__ctrl_area",
                'type' => "control",
                'label' => "Area",
                'desc' => "Interactive \"Area\" button/control inside Universal Search Engine (OmniSearch) (Portfolio -> Search Engine (/search)). Used to trigger \"Area\" within Universal Search Engine (OmniSearch).",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/05_search__ctrl_area.png"
            ],
            [
                'slug' => "05_search__ctrl_phone_numbers",
                'type' => "control",
                'label' => "Phone Numbers",
                'desc' => "Interactive \"Phone Numbers\" button/control inside Universal Search Engine (OmniSearch) (Portfolio -> Search Engine (/search)). Used to trigger \"Phone Numbers\" within Universal Search Engine (OmniSearch).",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/05_search__ctrl_phone_numbers.png"
            ],
            [
                'slug' => "05_search__ctrl_emirates_id",
                'type' => "control",
                'label' => "Emirates ID",
                'desc' => "Interactive \"Emirates ID\" button/control inside Universal Search Engine (OmniSearch) (Portfolio -> Search Engine (/search)). Used to trigger \"Emirates ID\" within Universal Search Engine (OmniSearch).",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/05_search__ctrl_emirates_id.png"
            ],
            [
                'slug' => "05_search__ctrl_lead_id",
                'type' => "control",
                'label' => "Lead ID",
                'desc' => "Interactive \"Lead ID\" button/control inside Universal Search Engine (OmniSearch) (Portfolio -> Search Engine (/search)). Used to trigger \"Lead ID\" within Universal Search Engine (OmniSearch).",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/05_search__ctrl_lead_id.png"
            ],
            [
                'slug' => "05_search__ctrl_bitrix_id",
                'type' => "control",
                'label' => "Bitrix ID",
                'desc' => "Interactive \"Bitrix ID\" button/control inside Universal Search Engine (OmniSearch) (Portfolio -> Search Engine (/search)). Used to trigger \"Bitrix ID\" within Universal Search Engine (OmniSearch).",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/05_search__ctrl_bitrix_id.png"
            ],
            [
                'slug' => "05_search__ctrl_master_leads_id",
                'type' => "control",
                'label' => "Master Leads ID",
                'desc' => "Interactive \"Master Leads ID\" button/control inside Universal Search Engine (OmniSearch) (Portfolio -> Search Engine (/search)). Used to trigger \"Master Leads ID\" within Universal Search Engine (OmniSearch).",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/05_search__ctrl_master_leads_id.png"
            ]
        ]
    ],
    'workflows' => [
        'title' => "n8n Automated Workflows",
        'path' => "Operations -> Workflows (/workflows)",
        'summary' => "View active/error n8n automation workflows, filter status, and inspect telemetry.",
        'screenshots' => [
            [
                'slug' => "06_workflows__full",
                'type' => "full_view",
                'label' => "n8n Automated Workflows Directory",
                'desc' => "Full-screen view of n8n Automated Workflows Directory (Operations -> Workflows (/workflows)). Use this reference to orient users to the overall layout, navigation controls, cards, and action areas of n8n Automated Workflows Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/06_workflows__full.png"
            ],
            [
                'slug' => "06_workflows__ctrl_refresh",
                'type' => "control",
                'label' => "Refresh",
                'desc' => "\"Refresh\" button in n8n Automated Workflows Directory (Operations -> Workflows (/workflows)). Re-fetches live data from Supabase/APIs to update the displayed metrics and tables.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/06_workflows__ctrl_refresh.png"
            ],
            [
                'slug' => "06_workflows__ctrl_automation_canvas_admin",
                'type' => "control",
                'label' => "Automation Canvas (Admin)",
                'desc' => "Navigation link \"Automation Canvas (Admin)\" inside n8n Automated Workflows Directory (Operations -> Workflows (/workflows)). Clicking opens the corresponding view or external tool.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/06_workflows__ctrl_automation_canvas_admin.png"
            ],
            [
                'slug' => "06_workflows__ctrl_search_workflows_by_name_folder_tag_or_id",
                'type' => "control",
                'label' => "Search workflows by name, folder, tag, or ID...",
                'desc' => "Text input field \"Search workflows by name, folder, tag, or ID...\" inside n8n Automated Workflows Directory (Operations -> Workflows (/workflows)). Type here to enter \"Search workflows by name, folder, tag, or ID...\" or filter matching records.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/06_workflows__ctrl_search_workflows_by_name_folder_tag_or_id.png"
            ],
            [
                'slug' => "06_workflows__ctrl_all_255",
                'type' => "control",
                'label' => "All (255)",
                'desc' => "Interactive \"All (255)\" button/control inside n8n Automated Workflows Directory (Operations -> Workflows (/workflows)). Used to trigger \"All (255)\" within n8n Automated Workflows Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/06_workflows__ctrl_all_255.png"
            ],
            [
                'slug' => "06_workflows__ctrl_active_42",
                'type' => "control",
                'label' => "Active (42)",
                'desc' => "Interactive \"Active (42)\" button/control inside n8n Automated Workflows Directory (Operations -> Workflows (/workflows)). Used to trigger \"Active (42)\" within n8n Automated Workflows Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/06_workflows__ctrl_active_42.png"
            ],
            [
                'slug' => "06_workflows__ctrl_paused_213",
                'type' => "control",
                'label' => "Paused (213)",
                'desc' => "Interactive \"Paused (213)\" button/control inside n8n Automated Workflows Directory (Operations -> Workflows (/workflows)). Used to trigger \"Paused (213)\" within n8n Automated Workflows Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/06_workflows__ctrl_paused_213.png"
            ],
            [
                'slug' => "06_workflows__ctrl_executed_today_18",
                'type' => "control",
                'label' => "Executed Today (18)",
                'desc' => "Interactive \"Executed Today (18)\" button/control inside n8n Automated Workflows Directory (Operations -> Workflows (/workflows)). Used to trigger \"Executed Today (18)\" within n8n Automated Workflows Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/06_workflows__ctrl_executed_today_18.png"
            ],
            [
                'slug' => "06_workflows__ctrl_errors_0",
                'type' => "control",
                'label' => "Errors (0)",
                'desc' => "Interactive \"Errors (0)\" button/control inside n8n Automated Workflows Directory (Operations -> Workflows (/workflows)). Used to trigger \"Errors (0)\" within n8n Automated Workflows Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/06_workflows__ctrl_errors_0.png"
            ],
            [
                'slug' => "06_workflows__ctrl_all_folders_255_general_202_elevyx_17_owners_dat",
                'type' => "control",
                'label' => "All Folders (255) General (202) Elevyx (17) Owners Data (10) Sell & Rent Agent (",
                'desc' => "Dropdown selector \"All Folders (255) General (202) Elevyx (17) Owners Data (10) Sell & Rent Agent (\" inside n8n Automated Workflows Directory (Operations -> Workflows (/workflows)). Click to choose an option for \"All Folders (255) General (202) Elevyx (17) Owners Data (10) Sell & Rent Agent (\".",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/06_workflows__ctrl_all_folders_255_general_202_elevyx_17_owners_dat.png"
            ],
            [
                'slug' => "06_workflows__ctrl_last_modified_in_canvas_last_executed_recent_mos",
                'type' => "control",
                'label' => "Last modified in canvas Last executed (recent) Most errors today Highest latency",
                'desc' => "Dropdown selector \"Last modified in canvas Last executed (recent) Most errors today Highest latency\" inside n8n Automated Workflows Directory (Operations -> Workflows (/workflows)). Click to choose an option for \"Last modified in canvas Last executed (recent) Most errors today Highest latency\".",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/06_workflows__ctrl_last_modified_in_canvas_last_executed_recent_mos.png"
            ],
            [
                'slug' => "06_workflows__ctrl_15_per_page_25_per_page_50_per_page_100_per_page",
                'type' => "control",
                'label' => "15 per page 25 per page 50 per page 100 per page All workflows",
                'desc' => "Dropdown selector \"15 per page 25 per page 50 per page 100 per page All workflows\" inside n8n Automated Workflows Directory (Operations -> Workflows (/workflows)). Click to choose an option for \"15 per page 25 per page 50 per page 100 per page All workflows\".",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/06_workflows__ctrl_15_per_page_25_per_page_50_per_page_100_per_page.png"
            ],
            [
                'slug' => "06_workflows__ctrl_previous_page",
                'type' => "control",
                'label' => "Previous page",
                'desc' => "Interactive \"Previous page\" button/control inside n8n Automated Workflows Directory (Operations -> Workflows (/workflows)). Used to trigger \"Previous page\" within n8n Automated Workflows Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/06_workflows__ctrl_previous_page.png"
            ],
            [
                'slug' => "06_workflows__ctrl_1",
                'type' => "control",
                'label' => "1",
                'desc' => "Interactive \"1\" button/control inside n8n Automated Workflows Directory (Operations -> Workflows (/workflows)). Used to trigger \"1\" within n8n Automated Workflows Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/06_workflows__ctrl_1.png"
            ],
            [
                'slug' => "06_workflows__ctrl_3",
                'type' => "control",
                'label' => "3",
                'desc' => "Interactive \"3\" button/control inside n8n Automated Workflows Directory (Operations -> Workflows (/workflows)). Used to trigger \"3\" within n8n Automated Workflows Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/06_workflows__ctrl_3.png"
            ],
            [
                'slug' => "06_workflows__ctrl_4",
                'type' => "control",
                'label' => "4",
                'desc' => "Interactive \"4\" button/control inside n8n Automated Workflows Directory (Operations -> Workflows (/workflows)). Used to trigger \"4\" within n8n Automated Workflows Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/06_workflows__ctrl_4.png"
            ],
            [
                'slug' => "06_workflows__ctrl_5",
                'type' => "control",
                'label' => "5",
                'desc' => "Interactive \"5\" button/control inside n8n Automated Workflows Directory (Operations -> Workflows (/workflows)). Used to trigger \"5\" within n8n Automated Workflows Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/06_workflows__ctrl_5.png"
            ],
            [
                'slug' => "06_workflows__ctrl_11",
                'type' => "control",
                'label' => "11",
                'desc' => "Interactive \"11\" button/control inside n8n Automated Workflows Directory (Operations -> Workflows (/workflows)). Used to trigger \"11\" within n8n Automated Workflows Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/06_workflows__ctrl_11.png"
            ],
            [
                'slug' => "06_workflows__ctrl_next_page",
                'type' => "control",
                'label' => "Next page",
                'desc' => "Interactive \"Next page\" button/control inside n8n Automated Workflows Directory (Operations -> Workflows (/workflows)). Used to trigger \"Next page\" within n8n Automated Workflows Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/06_workflows__ctrl_next_page.png"
            ]
        ]
    ],
    'data_cleaning' => [
        'title' => "Data Cleaning & Lead Ingestion Studio",
        'path' => "Operations -> Data Cleaning (/leads)",
        'summary' => "Drop/browse CSV or Excel files, Load Sample, inspect Original vs Mapped Out Columns, switch Original/Cleaned File views, filter Entire file / In-File Duplicates / Already in CRM / Invalid, Export CSV, and Push to Database.",
        'screenshots' => [
            [
                'slug' => "07_data_cleaning__full",
                'type' => "full_view",
                'label' => "Data Cleaning & Lead Ingestion Studio",
                'desc' => "Full-screen view of Data Cleaning & Lead Ingestion Studio (Operations -> Data Cleaning (/leads)). Use this reference to orient users to the overall layout, navigation controls, cards, and action areas of Data Cleaning & Lead Ingestion Studio.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/07_data_cleaning__full.png"
            ],
            [
                'slug' => "07b_data_cleaning_loaded__full",
                'type' => "full_view",
                'label' => "Data Cleaning Post-Upload View (Columns, Filters, Export, Push)",
                'desc' => "Full-screen view of Data Cleaning Post-Upload View (Operations -> Data Cleaning (/leads)). Use this reference to orient users to the overall layout, navigation controls, cards, and action areas of Data Cleaning Post-Upload View.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/07b_data_cleaning_loaded__full.png"
            ],
            [
                'slug' => "07_data_cleaning__ctrl_load_jumeirah_islands_sample",
                'type' => "control",
                'label' => "Load Jumeirah Islands Sample",
                'desc' => "\"Load Jumeirah Islands Sample\" button in Data Cleaning (Operations -> Data Cleaning (/leads)). Loads a sample raw developer Excel/CSV sheet so users can test column mapping, duplicate filtering, and export without uploading a file.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/07_data_cleaning__ctrl_load_jumeirah_islands_sample.png"
            ],
            [
                'slug' => "07_data_cleaning__ctrl_sync",
                'type' => "control",
                'label' => "Sync",
                'desc' => "Interactive \"Sync\" button/control inside Data Cleaning & Lead Ingestion Studio (Operations -> Data Cleaning (/leads)). Used to trigger \"Sync\" within Data Cleaning & Lead Ingestion Studio.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/07_data_cleaning__ctrl_sync.png"
            ],
            [
                'slug' => "07_data_cleaning__ctrl_maximize",
                'type' => "control",
                'label' => "Maximize",
                'desc' => "Interactive \"Maximize\" button/control inside Data Cleaning & Lead Ingestion Studio (Operations -> Data Cleaning (/leads)). Used to trigger \"Maximize\" within Data Cleaning & Lead Ingestion Studio.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/07_data_cleaning__ctrl_maximize.png"
            ],
            [
                'slug' => "07_data_cleaning__ctrl_search_cleaned_files",
                'type' => "control",
                'label' => "Search cleaned files...",
                'desc' => "Text input field \"Search cleaned files...\" inside Data Cleaning & Lead Ingestion Studio (Operations -> Data Cleaning (/leads)). Type here to enter \"Search cleaned files...\" or filter matching records.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/07_data_cleaning__ctrl_search_cleaned_files.png"
            ],
            [
                'slug' => "07_data_cleaning__ctrl_download_cleaned_excel",
                'type' => "control",
                'label' => "Download Cleaned Excel",
                'desc' => "Interactive \"Download Cleaned Excel\" button/control inside Data Cleaning & Lead Ingestion Studio (Operations -> Data Cleaning (/leads)). Used to trigger \"Download Cleaned Excel\" within Data Cleaning & Lead Ingestion Studio.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/07_data_cleaning__ctrl_download_cleaned_excel.png"
            ],
            [
                'slug' => "07_data_cleaning__ctrl_inspect_in_preview_table",
                'type' => "control",
                'label' => "Inspect in preview table",
                'desc' => "Interactive \"Inspect in preview table\" button/control inside Data Cleaning & Lead Ingestion Studio (Operations -> Data Cleaning (/leads)). Used to trigger \"Inspect in preview table\" within Data Cleaning & Lead Ingestion Studio.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/07_data_cleaning__ctrl_inspect_in_preview_table.png"
            ],
            [
                'slug' => "07_data_cleaning__ctrl_download_cleaned_csv",
                'type' => "control",
                'label' => "Download Cleaned CSV",
                'desc' => "Interactive \"Download Cleaned CSV\" button/control inside Data Cleaning & Lead Ingestion Studio (Operations -> Data Cleaning (/leads)). Used to trigger \"Download Cleaned CSV\" within Data Cleaning & Lead Ingestion Studio.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/07_data_cleaning__ctrl_download_cleaned_csv.png"
            ],
            [
                'slug' => "07_data_cleaning__ctrl_search_datasets_e_g_emaar_kempinski_al_satwa",
                'type' => "control",
                'label' => "Search datasets (e.g., Emaar, Kempinski, Al Satwa)...",
                'desc' => "Text input field \"Search datasets (e.g., Emaar, Kempinski, Al Satwa)...\" inside Data Cleaning & Lead Ingestion Studio (Operations -> Data Cleaning (/leads)). Type here to enter \"Search datasets (e.g., Emaar, Kempinski, Al Satwa)...\" or filter matching records.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/07_data_cleaning__ctrl_search_datasets_e_g_emaar_kempinski_al_satwa.png"
            ],
            [
                'slug' => "07b_data_cleaning_loaded__ctrl_load_jumeirah_islands_sample",
                'type' => "control",
                'label' => "Load Jumeirah Islands Sample",
                'desc' => "\"Load Jumeirah Islands Sample\" button in Data Cleaning (Operations -> Data Cleaning (/leads)). Loads a sample raw developer Excel/CSV sheet so users can test column mapping, duplicate filtering, and export without uploading a file.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/07b_data_cleaning_loaded__ctrl_load_jumeirah_islands_sample.png"
            ],
            [
                'slug' => "07b_data_cleaning_loaded__ctrl_standard_view",
                'type' => "control",
                'label' => "Standard View",
                'desc' => "Interactive \"Standard View\" button/control inside Data Cleaning Post-Upload View (Operations -> Data Cleaning (/leads)). Used to trigger \"Standard View\" within Data Cleaning Post-Upload View.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/07b_data_cleaning_loaded__ctrl_standard_view.png"
            ],
            [
                'slug' => "07b_data_cleaning_loaded__ctrl_all_8_columns",
                'type' => "control",
                'label' => "All 8 Columns",
                'desc' => "Interactive \"All 8 Columns\" button/control inside Data Cleaning Post-Upload View (Operations -> Data Cleaning (/leads)). Used to trigger \"All 8 Columns\" within Data Cleaning Post-Upload View.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/07b_data_cleaning_loaded__ctrl_all_8_columns.png"
            ]
        ]
    ],
    'data_library' => [
        'title' => "Data Library & Vendor Sources",
        'path' => "Operations -> Data Library (/datalibrary)",
        'summary' => "Browse and download ingested vendor source files and Parquet datasets.",
        'screenshots' => [
            [
                'slug' => "08_data_library__full",
                'type' => "full_view",
                'label' => "Data Library & Vendor Sources",
                'desc' => "Full-screen view of Data Library & Vendor Sources (Operations -> Data Library (/datalibrary)). Use this reference to orient users to the overall layout, navigation controls, cards, and action areas of Data Library & Vendor Sources.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/08_data_library__full.png"
            ],
            [
                'slug' => "08_data_library__ctrl_minimize_to_cleaning",
                'type' => "control",
                'label' => "Minimize to Cleaning",
                'desc' => "Interactive \"Minimize to Cleaning\" button/control inside Data Library & Vendor Sources (Operations -> Data Library (/datalibrary)). Used to trigger \"Minimize to Cleaning\" within Data Library & Vendor Sources.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/08_data_library__ctrl_minimize_to_cleaning.png"
            ],
            [
                'slug' => "08_data_library__ctrl_search_filename_or_status_e_g_al_satwa_palm",
                'type' => "control",
                'label' => "Search filename or status (e.g. al, satwa, palm)...",
                'desc' => "Text input field \"Search filename or status (e.g. al, satwa, palm)...\" inside Data Library & Vendor Sources (Operations -> Data Library (/datalibrary)). Type here to enter \"Search filename or status (e.g. al, satwa, palm)...\" or filter matching records.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/08_data_library__ctrl_search_filename_or_status_e_g_al_satwa_palm.png"
            ],
            [
                'slug' => "08_data_library__ctrl_search",
                'type' => "control",
                'label' => "Search",
                'desc' => "Interactive \"Search\" button/control inside Data Library & Vendor Sources (Operations -> Data Library (/datalibrary)). Used to trigger \"Search\" within Data Library & Vendor Sources.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/08_data_library__ctrl_search.png"
            ],
            [
                'slug' => "08_data_library__ctrl_all_formats_xlsx_xls",
                'type' => "control",
                'label' => "All Formats XLSX XLS",
                'desc' => "Dropdown selector \"All Formats XLSX XLS\" inside Data Library & Vendor Sources (Operations -> Data Library (/datalibrary)). Click to choose an option for \"All Formats XLSX XLS\".",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/08_data_library__ctrl_all_formats_xlsx_xls.png"
            ],
            [
                'slug' => "08_data_library__ctrl_all_sizes_500_kb_500_kb_2_mb_2_mb_10_mb_10_mb",
                'type' => "control",
                'label' => "All Sizes < 500 KB 500 KB – 2 MB 2 MB – 10 MB > 10 MB",
                'desc' => "Dropdown selector \"All Sizes < 500 KB 500 KB – 2 MB 2 MB – 10 MB > 10 MB\" inside Data Library & Vendor Sources (Operations -> Data Library (/datalibrary)). Click to choose an option for \"All Sizes < 500 KB 500 KB – 2 MB 2 MB – 10 MB > 10 MB\".",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/08_data_library__ctrl_all_sizes_500_kb_500_kb_2_mb_2_mb_10_mb_10_mb.png"
            ],
            [
                'slug' => "08_data_library__ctrl_all_statuses_processed_duplicates",
                'type' => "control",
                'label' => "All Statuses Processed Duplicates",
                'desc' => "Dropdown selector \"All Statuses Processed Duplicates\" inside Data Library & Vendor Sources (Operations -> Data Library (/datalibrary)). Click to choose an option for \"All Statuses Processed Duplicates\".",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/08_data_library__ctrl_all_statuses_processed_duplicates.png"
            ],
            [
                'slug' => "08_data_library__ctrl_default_order_file_name_a_z_file_name_z_a_accept",
                'type' => "control",
                'label' => "Default Order File Name (A–Z) File Name (Z–A) Accepted Rows (High to Low) Accept",
                'desc' => "Dropdown selector \"Default Order File Name (A–Z) File Name (Z–A) Accepted Rows (High to Low) Accept\" inside Data Library & Vendor Sources (Operations -> Data Library (/datalibrary)). Click to choose an option for \"Default Order File Name (A–Z) File Name (Z–A) Accepted Rows (High to Low) Accept\".",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/08_data_library__ctrl_default_order_file_name_a_z_file_name_z_a_accept.png"
            ],
            [
                'slug' => "08_data_library__ctrl_export_catalog_parquet",
                'type' => "control",
                'label' => "Export Catalog (.parquet)",
                'desc' => "Navigation link \"Export Catalog (.parquet)\" inside Data Library & Vendor Sources (Operations -> Data Library (/datalibrary)). Clicking opens the corresponding view or external tool.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/08_data_library__ctrl_export_catalog_parquet.png"
            ],
            [
                'slug' => "08_data_library__ctrl_25_50_100_200",
                'type' => "control",
                'label' => "25 50 100 200",
                'desc' => "Dropdown selector \"25 50 100 200\" inside Data Library & Vendor Sources (Operations -> Data Library (/datalibrary)). Click to choose an option for \"25 50 100 200\".",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/08_data_library__ctrl_25_50_100_200.png"
            ],
            [
                'slug' => "08_data_library__ctrl_previous",
                'type' => "control",
                'label' => "Previous",
                'desc' => "Interactive \"Previous\" button/control inside Data Library & Vendor Sources (Operations -> Data Library (/datalibrary)). Used to trigger \"Previous\" within Data Library & Vendor Sources.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/08_data_library__ctrl_previous.png"
            ],
            [
                'slug' => "08_data_library__ctrl_next",
                'type' => "control",
                'label' => "Next",
                'desc' => "Interactive \"Next\" button/control inside Data Library & Vendor Sources (Operations -> Data Library (/datalibrary)). Used to trigger \"Next\" within Data Library & Vendor Sources.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/08_data_library__ctrl_next.png"
            ]
        ]
    ],
    'listing_studio' => [
        'title' => "Listing Studio, New Listing & Listing Detail",
        'path' => "Operations -> Listing Studio (/listing)",
        'summary' => "View listings, click + New Listing (/new-listing) to create a property listing, or open any listing for Photo Studio, Copy Studio, NOC Studio, and Bitrix sync.",
        'screenshots' => [
            [
                'slug' => "09_listing_studio__full",
                'type' => "full_view",
                'label' => "Listing Studio Directory",
                'desc' => "Full-screen view of Listing Studio Directory (Operations -> Listing Studio (/listing)). Use this reference to orient users to the overall layout, navigation controls, cards, and action areas of Listing Studio Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09_listing_studio__full.png"
            ],
            [
                'slug' => "09b_new_listing__full",
                'type' => "full_view",
                'label' => "Create New Listing Form",
                'desc' => "Full-screen view of Create New Listing Form (Operations -> Listing Studio (/listing)). Use this reference to orient users to the overall layout, navigation controls, cards, and action areas of Create New Listing Form.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09b_new_listing__full.png"
            ],
            [
                'slug' => "09c_listing_detail__full",
                'type' => "full_view",
                'label' => "Listing Detail Studio",
                'desc' => "Full-screen view of Listing Detail Studio (Operations -> Listing Studio (/listing)). Use this reference to orient users to the overall layout, navigation controls, cards, and action areas of Listing Detail Studio.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09c_listing_detail__full.png"
            ],
            [
                'slug' => "09_listing_studio__ctrl_create_new_listing",
                'type' => "control",
                'label' => "Create New Listing",
                'desc' => "\"Create New Listing\" button in Listing Studio (Operations -> Listing Studio (/listing)). Clicking this opens the Create New Listing form (/new-listing) where agents enter property details, upload photos, and generate AI marketing copy.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09_listing_studio__ctrl_create_new_listing.png"
            ],
            [
                'slug' => "09_listing_studio__ctrl_search_by_property_name_reference_mg_2026_or_typ",
                'type' => "control",
                'label' => "Search by property name, reference (#MG-2026), or type...",
                'desc' => "Text input field \"Search by property name, reference (#MG-2026), or type...\" inside Listing Studio Directory (Operations -> Listing Studio (/listing)). Type here to enter \"Search by property name, reference (#MG-2026), or type...\" or filter matching records.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09_listing_studio__ctrl_search_by_property_name_reference_mg_2026_or_typ.png"
            ],
            [
                'slug' => "09_listing_studio__ctrl_newest_first_oldest_first_price_high_to_low_pric",
                'type' => "control",
                'label' => "Newest First Oldest First Price: High to Low Price: Low to High Most Photos Name",
                'desc' => "Dropdown selector \"Newest First Oldest First Price: High to Low Price: Low to High Most Photos Name\" inside Listing Studio Directory (Operations -> Listing Studio (/listing)). Click to choose an option for \"Newest First Oldest First Price: High to Low Price: Low to High Most Photos Name\".",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09_listing_studio__ctrl_newest_first_oldest_first_price_high_to_low_pric.png"
            ],
            [
                'slug' => "09_listing_studio__ctrl_all_status",
                'type' => "control",
                'label' => "All Status",
                'desc' => "Interactive \"All Status\" button/control inside Listing Studio Directory (Operations -> Listing Studio (/listing)). Used to trigger \"All Status\" within Listing Studio Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09_listing_studio__ctrl_all_status.png"
            ],
            [
                'slug' => "09_listing_studio__ctrl_completed",
                'type' => "control",
                'label' => "Completed",
                'desc' => "Interactive \"Completed\" button/control inside Listing Studio Directory (Operations -> Listing Studio (/listing)). Used to trigger \"Completed\" within Listing Studio Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09_listing_studio__ctrl_completed.png"
            ],
            [
                'slug' => "09_listing_studio__ctrl_processing",
                'type' => "control",
                'label' => "Processing",
                'desc' => "Interactive \"Processing\" button/control inside Listing Studio Directory (Operations -> Listing Studio (/listing)). Used to trigger \"Processing\" within Listing Studio Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09_listing_studio__ctrl_processing.png"
            ],
            [
                'slug' => "09_listing_studio__ctrl_draft",
                'type' => "control",
                'label' => "Draft",
                'desc' => "Interactive \"Draft\" button/control inside Listing Studio Directory (Operations -> Listing Studio (/listing)). Used to trigger \"Draft\" within Listing Studio Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09_listing_studio__ctrl_draft.png"
            ],
            [
                'slug' => "09_listing_studio__ctrl_all_types",
                'type' => "control",
                'label' => "All Types",
                'desc' => "Interactive \"All Types\" button/control inside Listing Studio Directory (Operations -> Listing Studio (/listing)). Used to trigger \"All Types\" within Listing Studio Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09_listing_studio__ctrl_all_types.png"
            ],
            [
                'slug' => "09_listing_studio__ctrl_apartment",
                'type' => "control",
                'label' => "Apartment",
                'desc' => "Interactive \"Apartment\" button/control inside Listing Studio Directory (Operations -> Listing Studio (/listing)). Used to trigger \"Apartment\" within Listing Studio Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09_listing_studio__ctrl_apartment.png"
            ],
            [
                'slug' => "09_listing_studio__ctrl_villa",
                'type' => "control",
                'label' => "Villa",
                'desc' => "Interactive \"Villa\" button/control inside Listing Studio Directory (Operations -> Listing Studio (/listing)). Used to trigger \"Villa\" within Listing Studio Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09_listing_studio__ctrl_villa.png"
            ],
            [
                'slug' => "09_listing_studio__ctrl_penthouse",
                'type' => "control",
                'label' => "Penthouse",
                'desc' => "Interactive \"Penthouse\" button/control inside Listing Studio Directory (Operations -> Listing Studio (/listing)). Used to trigger \"Penthouse\" within Listing Studio Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09_listing_studio__ctrl_penthouse.png"
            ],
            [
                'slug' => "09_listing_studio__ctrl_townhouse",
                'type' => "control",
                'label' => "Townhouse",
                'desc' => "Interactive \"Townhouse\" button/control inside Listing Studio Directory (Operations -> Listing Studio (/listing)). Used to trigger \"Townhouse\" within Listing Studio Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09_listing_studio__ctrl_townhouse.png"
            ],
            [
                'slug' => "09_listing_studio__ctrl_commercial",
                'type' => "control",
                'label' => "Commercial",
                'desc' => "Interactive \"Commercial\" button/control inside Listing Studio Directory (Operations -> Listing Studio (/listing)). Used to trigger \"Commercial\" within Listing Studio Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09_listing_studio__ctrl_commercial.png"
            ],
            [
                'slug' => "09_listing_studio__ctrl_land",
                'type' => "control",
                'label' => "Land",
                'desc' => "Interactive \"Land\" button/control inside Listing Studio Directory (Operations -> Listing Studio (/listing)). Used to trigger \"Land\" within Listing Studio Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09_listing_studio__ctrl_land.png"
            ],
            [
                'slug' => "09_listing_studio__ctrl_full_building",
                'type' => "control",
                'label' => "Full Building",
                'desc' => "Interactive \"Full Building\" button/control inside Listing Studio Directory (Operations -> Listing Studio (/listing)). Used to trigger \"Full Building\" within Listing Studio Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09_listing_studio__ctrl_full_building.png"
            ],
            [
                'slug' => "09_listing_studio__ctrl_delete_listing",
                'type' => "control",
                'label' => "Delete Listing",
                'desc' => "Interactive \"Delete Listing\" button/control inside Listing Studio Directory (Operations -> Listing Studio (/listing)). Used to trigger \"Delete Listing\" within Listing Studio Directory.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09_listing_studio__ctrl_delete_listing.png"
            ],
            [
                'slug' => "09b_new_listing__ctrl_back_to_listings",
                'type' => "control",
                'label' => "← Back to Listings",
                'desc' => "Interactive \"← Back to Listings\" button/control inside Create New Listing Form (Operations -> Listing Studio (/listing)). Used to trigger \"← Back to Listings\" within Create New Listing Form.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09b_new_listing__ctrl_back_to_listings.png"
            ],
            [
                'slug' => "09b_new_listing__ctrl_e_g_marina_gate_2_dubai_marina",
                'type' => "control",
                'label' => "e.g. Marina Gate 2, Dubai Marina",
                'desc' => "Text input field \"e.g. Marina Gate 2, Dubai Marina\" inside Create New Listing Form (Operations -> Listing Studio (/listing)). Type here to enter \"e.g. Marina Gate 2, Dubai Marina\" or filter matching records.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09b_new_listing__ctrl_e_g_marina_gate_2_dubai_marina.png"
            ],
            [
                'slug' => "09b_new_listing__ctrl_e_g_mg_2026_09",
                'type' => "control",
                'label' => "e.g. MG-2026-09",
                'desc' => "Text input field \"e.g. MG-2026-09\" inside Create New Listing Form (Operations -> Listing Studio (/listing)). Type here to enter \"e.g. MG-2026-09\" or filter matching records.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09b_new_listing__ctrl_e_g_mg_2026_09.png"
            ],
            [
                'slug' => "09b_new_listing__ctrl_for_sale",
                'type' => "control",
                'label' => "For Sale",
                'desc' => "Interactive \"For Sale\" button/control inside Create New Listing Form (Operations -> Listing Studio (/listing)). Used to trigger \"For Sale\" within Create New Listing Form.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09b_new_listing__ctrl_for_sale.png"
            ],
            [
                'slug' => "09b_new_listing__ctrl_for_rent",
                'type' => "control",
                'label' => "For Rent",
                'desc' => "Interactive \"For Rent\" button/control inside Create New Listing Form (Operations -> Listing Studio (/listing)). Used to trigger \"For Rent\" within Create New Listing Form.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09b_new_listing__ctrl_for_rent.png"
            ],
            [
                'slug' => "09b_new_listing__ctrl_e_g_2_850_000",
                'type' => "control",
                'label' => "e.g. 2,850,000",
                'desc' => "Text input field \"e.g. 2,850,000\" inside Create New Listing Form (Operations -> Listing Studio (/listing)). Type here to enter \"e.g. 2,850,000\" or filter matching records.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09b_new_listing__ctrl_e_g_2_850_000.png"
            ],
            [
                'slug' => "09b_new_listing__ctrl_apartment_villa_townhouse_land_plot_office_wareh",
                'type' => "control",
                'label' => "Apartment Villa Townhouse Land (Plot) Office Warehouse Shop / Retail Full Buildi",
                'desc' => "Dropdown selector \"Apartment Villa Townhouse Land (Plot) Office Warehouse Shop / Retail Full Buildi\" inside Create New Listing Form (Operations -> Listing Studio (/listing)). Click to choose an option for \"Apartment Villa Townhouse Land (Plot) Office Warehouse Shop / Retail Full Buildi\".",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09b_new_listing__ctrl_apartment_villa_townhouse_land_plot_office_wareh.png"
            ],
            [
                'slug' => "09b_new_listing__ctrl_studio_1_bedroom_2_bedrooms_3_bedrooms_4_bedroom",
                'type' => "control",
                'label' => "Studio 1 Bedroom 2 Bedrooms 3 Bedrooms 4 Bedrooms 5+ Bedrooms",
                'desc' => "Dropdown selector \"Studio 1 Bedroom 2 Bedrooms 3 Bedrooms 4 Bedrooms 5+ Bedrooms\" inside Create New Listing Form (Operations -> Listing Studio (/listing)). Click to choose an option for \"Studio 1 Bedroom 2 Bedrooms 3 Bedrooms 4 Bedrooms 5+ Bedrooms\".",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09b_new_listing__ctrl_studio_1_bedroom_2_bedrooms_3_bedrooms_4_bedroom.png"
            ],
            [
                'slug' => "09b_new_listing__ctrl_1_bath_2_baths_3_baths_4_baths_5_baths",
                'type' => "control",
                'label' => "1 Bath 2 Baths 3 Baths 4 Baths 5+ Baths",
                'desc' => "Dropdown selector \"1 Bath 2 Baths 3 Baths 4 Baths 5+ Baths\" inside Create New Listing Form (Operations -> Listing Studio (/listing)). Click to choose an option for \"1 Bath 2 Baths 3 Baths 4 Baths 5+ Baths\".",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09b_new_listing__ctrl_1_bath_2_baths_3_baths_4_baths_5_baths.png"
            ],
            [
                'slug' => "09b_new_listing__ctrl_e_g_1_450",
                'type' => "control",
                'label' => "e.g. 1,450",
                'desc' => "Text input field \"e.g. 1,450\" inside Create New Listing Form (Operations -> Listing Studio (/listing)). Type here to enter \"e.g. 1,450\" or filter matching records.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09b_new_listing__ctrl_e_g_1_450.png"
            ],
            [
                'slug' => "09c_listing_detail__ctrl_create_new_listing",
                'type' => "control",
                'label' => "Create New Listing",
                'desc' => "\"Create New Listing\" button in Listing Studio (Operations -> Listing Studio (/listing)). Clicking this opens the Create New Listing form (/new-listing) where agents enter property details, upload photos, and generate AI marketing copy.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09c_listing_detail__ctrl_create_new_listing.png"
            ],
            [
                'slug' => "09c_listing_detail__ctrl_search_by_property_name_reference_mg_2026_or_typ",
                'type' => "control",
                'label' => "Search by property name, reference (#MG-2026), or type...",
                'desc' => "Text input field \"Search by property name, reference (#MG-2026), or type...\" inside Listing Detail Studio (Operations -> Listing Studio (/listing)). Type here to enter \"Search by property name, reference (#MG-2026), or type...\" or filter matching records.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09c_listing_detail__ctrl_search_by_property_name_reference_mg_2026_or_typ.png"
            ],
            [
                'slug' => "09c_listing_detail__ctrl_newest_first_oldest_first_price_high_to_low_pric",
                'type' => "control",
                'label' => "Newest First Oldest First Price: High to Low Price: Low to High Most Photos Name",
                'desc' => "Dropdown selector \"Newest First Oldest First Price: High to Low Price: Low to High Most Photos Name\" inside Listing Detail Studio (Operations -> Listing Studio (/listing)). Click to choose an option for \"Newest First Oldest First Price: High to Low Price: Low to High Most Photos Name\".",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09c_listing_detail__ctrl_newest_first_oldest_first_price_high_to_low_pric.png"
            ],
            [
                'slug' => "09c_listing_detail__ctrl_all_status",
                'type' => "control",
                'label' => "All Status",
                'desc' => "Interactive \"All Status\" button/control inside Listing Detail Studio (Operations -> Listing Studio (/listing)). Used to trigger \"All Status\" within Listing Detail Studio.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09c_listing_detail__ctrl_all_status.png"
            ],
            [
                'slug' => "09c_listing_detail__ctrl_completed",
                'type' => "control",
                'label' => "Completed",
                'desc' => "Interactive \"Completed\" button/control inside Listing Detail Studio (Operations -> Listing Studio (/listing)). Used to trigger \"Completed\" within Listing Detail Studio.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09c_listing_detail__ctrl_completed.png"
            ],
            [
                'slug' => "09c_listing_detail__ctrl_processing",
                'type' => "control",
                'label' => "Processing",
                'desc' => "Interactive \"Processing\" button/control inside Listing Detail Studio (Operations -> Listing Studio (/listing)). Used to trigger \"Processing\" within Listing Detail Studio.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09c_listing_detail__ctrl_processing.png"
            ],
            [
                'slug' => "09c_listing_detail__ctrl_draft",
                'type' => "control",
                'label' => "Draft",
                'desc' => "Interactive \"Draft\" button/control inside Listing Detail Studio (Operations -> Listing Studio (/listing)). Used to trigger \"Draft\" within Listing Detail Studio.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09c_listing_detail__ctrl_draft.png"
            ],
            [
                'slug' => "09c_listing_detail__ctrl_all_types",
                'type' => "control",
                'label' => "All Types",
                'desc' => "Interactive \"All Types\" button/control inside Listing Detail Studio (Operations -> Listing Studio (/listing)). Used to trigger \"All Types\" within Listing Detail Studio.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09c_listing_detail__ctrl_all_types.png"
            ],
            [
                'slug' => "09c_listing_detail__ctrl_apartment",
                'type' => "control",
                'label' => "Apartment",
                'desc' => "Interactive \"Apartment\" button/control inside Listing Detail Studio (Operations -> Listing Studio (/listing)). Used to trigger \"Apartment\" within Listing Detail Studio.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09c_listing_detail__ctrl_apartment.png"
            ],
            [
                'slug' => "09c_listing_detail__ctrl_villa",
                'type' => "control",
                'label' => "Villa",
                'desc' => "Interactive \"Villa\" button/control inside Listing Detail Studio (Operations -> Listing Studio (/listing)). Used to trigger \"Villa\" within Listing Detail Studio.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09c_listing_detail__ctrl_villa.png"
            ],
            [
                'slug' => "09c_listing_detail__ctrl_penthouse",
                'type' => "control",
                'label' => "Penthouse",
                'desc' => "Interactive \"Penthouse\" button/control inside Listing Detail Studio (Operations -> Listing Studio (/listing)). Used to trigger \"Penthouse\" within Listing Detail Studio.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09c_listing_detail__ctrl_penthouse.png"
            ],
            [
                'slug' => "09c_listing_detail__ctrl_townhouse",
                'type' => "control",
                'label' => "Townhouse",
                'desc' => "Interactive \"Townhouse\" button/control inside Listing Detail Studio (Operations -> Listing Studio (/listing)). Used to trigger \"Townhouse\" within Listing Detail Studio.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09c_listing_detail__ctrl_townhouse.png"
            ],
            [
                'slug' => "09c_listing_detail__ctrl_commercial",
                'type' => "control",
                'label' => "Commercial",
                'desc' => "Interactive \"Commercial\" button/control inside Listing Detail Studio (Operations -> Listing Studio (/listing)). Used to trigger \"Commercial\" within Listing Detail Studio.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09c_listing_detail__ctrl_commercial.png"
            ],
            [
                'slug' => "09c_listing_detail__ctrl_land",
                'type' => "control",
                'label' => "Land",
                'desc' => "Interactive \"Land\" button/control inside Listing Detail Studio (Operations -> Listing Studio (/listing)). Used to trigger \"Land\" within Listing Detail Studio.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/09c_listing_detail__ctrl_land.png"
            ]
        ]
    ],
    'voice_agent' => [
        'title' => "Voice Agent Centre & Call 360",
        'path' => "Operations -> Voice Agent Centre (/voiceagent)",
        'summary' => "Filter calls by date/account/status, inspect call logs, and click any row for Voice Agent 360 (audio recording, transcript, and PDF audit download).",
        'screenshots' => [
            [
                'slug' => "10_voice_agent__full",
                'type' => "full_view",
                'label' => "Voice Agent Centre & Call Logs",
                'desc' => "Full-screen view of Voice Agent Centre & Call Logs (Operations -> Voice Agent Centre (/voiceagent)). Use this reference to orient users to the overall layout, navigation controls, cards, and action areas of Voice Agent Centre & Call Logs.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/10_voice_agent__full.png"
            ],
            [
                'slug' => "10_voice_agent__ctrl_refresh",
                'type' => "control",
                'label' => "Refresh",
                'desc' => "\"Refresh\" button in Voice Agent Centre & Call Logs (Operations -> Voice Agent Centre (/voiceagent)). Re-fetches live data from Supabase/APIs to update the displayed metrics and tables.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/10_voice_agent__ctrl_refresh.png"
            ],
            [
                'slug' => "10_voice_agent__ctrl_day",
                'type' => "control",
                'label' => "Day",
                'desc' => "Interactive \"Day\" button/control inside Voice Agent Centre & Call Logs (Operations -> Voice Agent Centre (/voiceagent)). Used to trigger \"Day\" within Voice Agent Centre & Call Logs.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/10_voice_agent__ctrl_day.png"
            ],
            [
                'slug' => "10_voice_agent__ctrl_week",
                'type' => "control",
                'label' => "Week",
                'desc' => "Interactive \"Week\" button/control inside Voice Agent Centre & Call Logs (Operations -> Voice Agent Centre (/voiceagent)). Used to trigger \"Week\" within Voice Agent Centre & Call Logs.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/10_voice_agent__ctrl_week.png"
            ],
            [
                'slug' => "10_voice_agent__ctrl_month",
                'type' => "control",
                'label' => "Month",
                'desc' => "Interactive \"Month\" button/control inside Voice Agent Centre & Call Logs (Operations -> Voice Agent Centre (/voiceagent)). Used to trigger \"Month\" within Voice Agent Centre & Call Logs.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/10_voice_agent__ctrl_month.png"
            ],
            [
                'slug' => "10_voice_agent__ctrl_custom_range",
                'type' => "control",
                'label' => "Custom Range",
                'desc' => "Interactive \"Custom Range\" button/control inside Voice Agent Centre & Call Logs (Operations -> Voice Agent Centre (/voiceagent)). Used to trigger \"Custom Range\" within Voice Agent Centre & Call Logs.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/10_voice_agent__ctrl_custom_range.png"
            ],
            [
                'slug' => "10_voice_agent__ctrl_all_time",
                'type' => "control",
                'label' => "All Time",
                'desc' => "Interactive \"All Time\" button/control inside Voice Agent Centre & Call Logs (Operations -> Voice Agent Centre (/voiceagent)). Used to trigger \"All Time\" within Voice Agent Centre & Call Logs.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/10_voice_agent__ctrl_all_time.png"
            ],
            [
                'slug' => "10_voice_agent__ctrl_previous_month",
                'type' => "control",
                'label' => "Previous Month",
                'desc' => "Interactive \"Previous Month\" button/control inside Voice Agent Centre & Call Logs (Operations -> Voice Agent Centre (/voiceagent)). Used to trigger \"Previous Month\" within Voice Agent Centre & Call Logs.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/10_voice_agent__ctrl_previous_month.png"
            ],
            [
                'slug' => "10_voice_agent__ctrl_next_month",
                'type' => "control",
                'label' => "Next Month",
                'desc' => "Interactive \"Next Month\" button/control inside Voice Agent Centre & Call Logs (Operations -> Voice Agent Centre (/voiceagent)). Used to trigger \"Next Month\" within Voice Agent Centre & Call Logs.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/10_voice_agent__ctrl_next_month.png"
            ],
            [
                'slug' => "10_voice_agent__ctrl_1",
                'type' => "control",
                'label' => "1",
                'desc' => "Interactive \"1\" button/control inside Voice Agent Centre & Call Logs (Operations -> Voice Agent Centre (/voiceagent)). Used to trigger \"1\" within Voice Agent Centre & Call Logs.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/10_voice_agent__ctrl_1.png"
            ],
            [
                'slug' => "10_voice_agent__ctrl_3",
                'type' => "control",
                'label' => "3",
                'desc' => "Interactive \"3\" button/control inside Voice Agent Centre & Call Logs (Operations -> Voice Agent Centre (/voiceagent)). Used to trigger \"3\" within Voice Agent Centre & Call Logs.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/10_voice_agent__ctrl_3.png"
            ],
            [
                'slug' => "10_voice_agent__ctrl_4",
                'type' => "control",
                'label' => "4",
                'desc' => "Interactive \"4\" button/control inside Voice Agent Centre & Call Logs (Operations -> Voice Agent Centre (/voiceagent)). Used to trigger \"4\" within Voice Agent Centre & Call Logs.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/10_voice_agent__ctrl_4.png"
            ],
            [
                'slug' => "10_voice_agent__ctrl_5",
                'type' => "control",
                'label' => "5",
                'desc' => "Interactive \"5\" button/control inside Voice Agent Centre & Call Logs (Operations -> Voice Agent Centre (/voiceagent)). Used to trigger \"5\" within Voice Agent Centre & Call Logs.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/10_voice_agent__ctrl_5.png"
            ],
            [
                'slug' => "10_voice_agent__ctrl_6",
                'type' => "control",
                'label' => "6",
                'desc' => "Interactive \"6\" button/control inside Voice Agent Centre & Call Logs (Operations -> Voice Agent Centre (/voiceagent)). Used to trigger \"6\" within Voice Agent Centre & Call Logs.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/10_voice_agent__ctrl_6.png"
            ],
            [
                'slug' => "10_voice_agent__ctrl_7",
                'type' => "control",
                'label' => "7",
                'desc' => "Interactive \"7\" button/control inside Voice Agent Centre & Call Logs (Operations -> Voice Agent Centre (/voiceagent)). Used to trigger \"7\" within Voice Agent Centre & Call Logs.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/10_voice_agent__ctrl_7.png"
            ],
            [
                'slug' => "10_voice_agent__ctrl_8",
                'type' => "control",
                'label' => "8",
                'desc' => "Interactive \"8\" button/control inside Voice Agent Centre & Call Logs (Operations -> Voice Agent Centre (/voiceagent)). Used to trigger \"8\" within Voice Agent Centre & Call Logs.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/10_voice_agent__ctrl_8.png"
            ],
            [
                'slug' => "10_voice_agent__ctrl_9",
                'type' => "control",
                'label' => "9",
                'desc' => "Interactive \"9\" button/control inside Voice Agent Centre & Call Logs (Operations -> Voice Agent Centre (/voiceagent)). Used to trigger \"9\" within Voice Agent Centre & Call Logs.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/10_voice_agent__ctrl_9.png"
            ],
            [
                'slug' => "10_voice_agent__ctrl_10",
                'type' => "control",
                'label' => "10",
                'desc' => "Interactive \"10\" button/control inside Voice Agent Centre & Call Logs (Operations -> Voice Agent Centre (/voiceagent)). Used to trigger \"10\" within Voice Agent Centre & Call Logs.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/10_voice_agent__ctrl_10.png"
            ],
            [
                'slug' => "10_voice_agent__ctrl_11",
                'type' => "control",
                'label' => "11",
                'desc' => "Interactive \"11\" button/control inside Voice Agent Centre & Call Logs (Operations -> Voice Agent Centre (/voiceagent)). Used to trigger \"11\" within Voice Agent Centre & Call Logs.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/10_voice_agent__ctrl_11.png"
            ],
            [
                'slug' => "10_voice_agent__ctrl_12",
                'type' => "control",
                'label' => "12",
                'desc' => "Interactive \"12\" button/control inside Voice Agent Centre & Call Logs (Operations -> Voice Agent Centre (/voiceagent)). Used to trigger \"12\" within Voice Agent Centre & Call Logs.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/10_voice_agent__ctrl_12.png"
            ],
            [
                'slug' => "10_voice_agent__ctrl_13",
                'type' => "control",
                'label' => "13",
                'desc' => "Interactive \"13\" button/control inside Voice Agent Centre & Call Logs (Operations -> Voice Agent Centre (/voiceagent)). Used to trigger \"13\" within Voice Agent Centre & Call Logs.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/10_voice_agent__ctrl_13.png"
            ],
            [
                'slug' => "10_voice_agent__ctrl_14",
                'type' => "control",
                'label' => "14",
                'desc' => "Interactive \"14\" button/control inside Voice Agent Centre & Call Logs (Operations -> Voice Agent Centre (/voiceagent)). Used to trigger \"14\" within Voice Agent Centre & Call Logs.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/10_voice_agent__ctrl_14.png"
            ],
            [
                'slug' => "10_voice_agent__ctrl_15",
                'type' => "control",
                'label' => "15",
                'desc' => "Interactive \"15\" button/control inside Voice Agent Centre & Call Logs (Operations -> Voice Agent Centre (/voiceagent)). Used to trigger \"15\" within Voice Agent Centre & Call Logs.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/10_voice_agent__ctrl_15.png"
            ],
            [
                'slug' => "10_voice_agent__ctrl_16",
                'type' => "control",
                'label' => "16",
                'desc' => "Interactive \"16\" button/control inside Voice Agent Centre & Call Logs (Operations -> Voice Agent Centre (/voiceagent)). Used to trigger \"16\" within Voice Agent Centre & Call Logs.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/10_voice_agent__ctrl_16.png"
            ],
            [
                'slug' => "10_voice_agent__ctrl_17",
                'type' => "control",
                'label' => "17",
                'desc' => "Interactive \"17\" button/control inside Voice Agent Centre & Call Logs (Operations -> Voice Agent Centre (/voiceagent)). Used to trigger \"17\" within Voice Agent Centre & Call Logs.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/10_voice_agent__ctrl_17.png"
            ],
            [
                'slug' => "10_voice_agent__ctrl_18",
                'type' => "control",
                'label' => "18",
                'desc' => "Interactive \"18\" button/control inside Voice Agent Centre & Call Logs (Operations -> Voice Agent Centre (/voiceagent)). Used to trigger \"18\" within Voice Agent Centre & Call Logs.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/10_voice_agent__ctrl_18.png"
            ],
            [
                'slug' => "10_voice_agent__ctrl_19",
                'type' => "control",
                'label' => "19",
                'desc' => "Interactive \"19\" button/control inside Voice Agent Centre & Call Logs (Operations -> Voice Agent Centre (/voiceagent)). Used to trigger \"19\" within Voice Agent Centre & Call Logs.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/10_voice_agent__ctrl_19.png"
            ],
            [
                'slug' => "10_voice_agent__ctrl_20",
                'type' => "control",
                'label' => "20",
                'desc' => "Interactive \"20\" button/control inside Voice Agent Centre & Call Logs (Operations -> Voice Agent Centre (/voiceagent)). Used to trigger \"20\" within Voice Agent Centre & Call Logs.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/10_voice_agent__ctrl_20.png"
            ],
            [
                'slug' => "10_voice_agent__ctrl_21",
                'type' => "control",
                'label' => "21",
                'desc' => "Interactive \"21\" button/control inside Voice Agent Centre & Call Logs (Operations -> Voice Agent Centre (/voiceagent)). Used to trigger \"21\" within Voice Agent Centre & Call Logs.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/10_voice_agent__ctrl_21.png"
            ],
            [
                'slug' => "10_voice_agent__ctrl_22",
                'type' => "control",
                'label' => "22",
                'desc' => "Interactive \"22\" button/control inside Voice Agent Centre & Call Logs (Operations -> Voice Agent Centre (/voiceagent)). Used to trigger \"22\" within Voice Agent Centre & Call Logs.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/10_voice_agent__ctrl_22.png"
            ],
            [
                'slug' => "10_voice_agent__ctrl_23",
                'type' => "control",
                'label' => "23",
                'desc' => "Interactive \"23\" button/control inside Voice Agent Centre & Call Logs (Operations -> Voice Agent Centre (/voiceagent)). Used to trigger \"23\" within Voice Agent Centre & Call Logs.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/10_voice_agent__ctrl_23.png"
            ],
            [
                'slug' => "10_voice_agent__ctrl_24",
                'type' => "control",
                'label' => "24",
                'desc' => "Interactive \"24\" button/control inside Voice Agent Centre & Call Logs (Operations -> Voice Agent Centre (/voiceagent)). Used to trigger \"24\" within Voice Agent Centre & Call Logs.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/10_voice_agent__ctrl_24.png"
            ],
            [
                'slug' => "10_voice_agent__ctrl_25",
                'type' => "control",
                'label' => "25",
                'desc' => "Interactive \"25\" button/control inside Voice Agent Centre & Call Logs (Operations -> Voice Agent Centre (/voiceagent)). Used to trigger \"25\" within Voice Agent Centre & Call Logs.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/10_voice_agent__ctrl_25.png"
            ],
            [
                'slug' => "10_voice_agent__ctrl_26",
                'type' => "control",
                'label' => "26",
                'desc' => "Interactive \"26\" button/control inside Voice Agent Centre & Call Logs (Operations -> Voice Agent Centre (/voiceagent)). Used to trigger \"26\" within Voice Agent Centre & Call Logs.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/10_voice_agent__ctrl_26.png"
            ],
            [
                'slug' => "10_voice_agent__ctrl_27",
                'type' => "control",
                'label' => "27",
                'desc' => "Interactive \"27\" button/control inside Voice Agent Centre & Call Logs (Operations -> Voice Agent Centre (/voiceagent)). Used to trigger \"27\" within Voice Agent Centre & Call Logs.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/10_voice_agent__ctrl_27.png"
            ],
            [
                'slug' => "10_voice_agent__ctrl_28",
                'type' => "control",
                'label' => "28",
                'desc' => "Interactive \"28\" button/control inside Voice Agent Centre & Call Logs (Operations -> Voice Agent Centre (/voiceagent)). Used to trigger \"28\" within Voice Agent Centre & Call Logs.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/10_voice_agent__ctrl_28.png"
            ],
            [
                'slug' => "10_voice_agent__ctrl_29",
                'type' => "control",
                'label' => "29",
                'desc' => "Interactive \"29\" button/control inside Voice Agent Centre & Call Logs (Operations -> Voice Agent Centre (/voiceagent)). Used to trigger \"29\" within Voice Agent Centre & Call Logs.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/10_voice_agent__ctrl_29.png"
            ],
            [
                'slug' => "10_voice_agent__ctrl_30",
                'type' => "control",
                'label' => "30",
                'desc' => "Interactive \"30\" button/control inside Voice Agent Centre & Call Logs (Operations -> Voice Agent Centre (/voiceagent)). Used to trigger \"30\" within Voice Agent Centre & Call Logs.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/10_voice_agent__ctrl_30.png"
            ],
            [
                'slug' => "10_voice_agent__ctrl_31",
                'type' => "control",
                'label' => "31",
                'desc' => "Interactive \"31\" button/control inside Voice Agent Centre & Call Logs (Operations -> Voice Agent Centre (/voiceagent)). Used to trigger \"31\" within Voice Agent Centre & Call Logs.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/10_voice_agent__ctrl_31.png"
            ],
            [
                'slug' => "10_voice_agent__ctrl_today",
                'type' => "control",
                'label' => "Today",
                'desc' => "Interactive \"Today\" button/control inside Voice Agent Centre & Call Logs (Operations -> Voice Agent Centre (/voiceagent)). Used to trigger \"Today\" within Voice Agent Centre & Call Logs.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/10_voice_agent__ctrl_today.png"
            ],
            [
                'slug' => "10_voice_agent__ctrl_all_calls",
                'type' => "control",
                'label' => "All Calls",
                'desc' => "Interactive \"All Calls\" button/control inside Voice Agent Centre & Call Logs (Operations -> Voice Agent Centre (/voiceagent)). Used to trigger \"All Calls\" within Voice Agent Centre & Call Logs.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/10_voice_agent__ctrl_all_calls.png"
            ]
        ]
    ],
    'ai_agent' => [
        'title' => "Maya AI Copilot",
        'path' => "Operations -> AI Agent (/agent)",
        'summary' => "Ask questions about owners, buildings, DLD market, calls, workflows, or how to use the dashboard.",
        'screenshots' => [
            [
                'slug' => "11_ai_agent__full",
                'type' => "full_view",
                'label' => "Maya AI Agent Copilot",
                'desc' => "Full-screen view of Maya AI Agent Copilot (Operations -> AI Agent (/agent)). Use this reference to orient users to the overall layout, navigation controls, cards, and action areas of Maya AI Agent Copilot.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/11_ai_agent__full.png"
            ],
            [
                'slug' => "11_ai_agent__ctrl_clear",
                'type' => "control",
                'label' => "Clear",
                'desc' => "Interactive \"Clear\" button/control inside Maya AI Agent Copilot (Operations -> AI Agent (/agent)). Used to trigger \"Clear\" within Maya AI Agent Copilot.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/11_ai_agent__ctrl_clear.png"
            ],
            [
                'slug' => "11_ai_agent__ctrl_download_today_s_call_audit_pdf",
                'type' => "control",
                'label' => "Download today's call audit PDF",
                'desc' => "Interactive \"Download today's call audit PDF\" button/control inside Maya AI Agent Copilot (Operations -> AI Agent (/agent)). Used to trigger \"Download today's call audit PDF\" within Maya AI Agent Copilot.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/11_ai_agent__ctrl_download_today_s_call_audit_pdf.png"
            ],
            [
                'slug' => "11_ai_agent__ctrl_get_latest_call_recording_audio",
                'type' => "control",
                'label' => "Get latest call recording audio",
                'desc' => "Interactive \"Get latest call recording audio\" button/control inside Maya AI Agent Copilot (Operations -> AI Agent (/agent)). Used to trigger \"Get latest call recording audio\" within Maya AI Agent Copilot.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/11_ai_agent__ctrl_get_latest_call_recording_audio.png"
            ],
            [
                'slug' => "11_ai_agent__ctrl_export_5_marina_owners_to_csv",
                'type' => "control",
                'label' => "Export 5 Marina owners to CSV",
                'desc' => "Interactive \"Export 5 Marina owners to CSV\" button/control inside Maya AI Agent Copilot (Operations -> AI Agent (/agent)). Used to trigger \"Export 5 Marina owners to CSV\" within Maya AI Agent Copilot.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/11_ai_agent__ctrl_export_5_marina_owners_to_csv.png"
            ],
            [
                'slug' => "11_ai_agent__ctrl_average_2_bed_price_in_business_bay",
                'type' => "control",
                'label' => "Average 2-bed price in Business Bay",
                'desc' => "Interactive \"Average 2-bed price in Business Bay\" button/control inside Maya AI Agent Copilot (Operations -> AI Agent (/agent)). Used to trigger \"Average 2-bed price in Business Bay\" within Maya AI Agent Copilot.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/11_ai_agent__ctrl_average_2_bed_price_in_business_bay.png"
            ],
            [
                'slug' => "11_ai_agent__ctrl_check_n8n_workflow_health_and_errors",
                'type' => "control",
                'label' => "Check n8n workflow health and errors",
                'desc' => "Interactive \"Check n8n workflow health and errors\" button/control inside Maya AI Agent Copilot (Operations -> AI Agent (/agent)). Used to trigger \"Check n8n workflow health and errors\" within Maya AI Agent Copilot.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/11_ai_agent__ctrl_check_n8n_workflow_health_and_errors.png"
            ],
            [
                'slug' => "11_ai_agent__ctrl_ask_anything_e_g_lead_transcript_89042_business_",
                'type' => "control",
                'label' => "Ask anything (e.g. Lead transcript 89042, Business Bay avg price, uncontacted ow",
                'desc' => "Text input field \"Ask anything (e.g. Lead transcript 89042, Business Bay avg price, uncontacted ow\" inside Maya AI Agent Copilot (Operations -> AI Agent (/agent)). Type here to enter \"Ask anything (e.g. Lead transcript 89042, Business Bay avg price, uncontacted ow\" or filter matching records.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/11_ai_agent__ctrl_ask_anything_e_g_lead_transcript_89042_business_.png"
            ],
            [
                'slug' => "11_ai_agent__ctrl_send",
                'type' => "control",
                'label' => "Send",
                'desc' => "Interactive \"Send\" button/control inside Maya AI Agent Copilot (Operations -> AI Agent (/agent)). Used to trigger \"Send\" within Maya AI Agent Copilot.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/11_ai_agent__ctrl_send.png"
            ]
        ]
    ],
    'my_activity' => [
        'title' => "My Activity & Audit Log",
        'path' => "Operations -> My Activity (/myactivity)",
        'summary' => "Review recent user and broker actions across the dashboard.",
        'screenshots' => [
            [
                'slug' => "12_my_activity__full",
                'type' => "full_view",
                'label' => "My Activity & Audit Log",
                'desc' => "Full-screen view of My Activity & Audit Log (Operations -> My Activity (/myactivity)). Use this reference to orient users to the overall layout, navigation controls, cards, and action areas of My Activity & Audit Log.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/12_my_activity__full.png"
            ],
            [
                'slug' => "12_my_activity__ctrl_responsible_akarsh_arora",
                'type' => "control",
                'label' => "RESPONSIBLE Akarsh Arora",
                'desc' => "Interactive \"RESPONSIBLE Akarsh Arora\" button/control inside My Activity & Audit Log (Operations -> My Activity (/myactivity)). Used to trigger \"RESPONSIBLE Akarsh Arora\" within My Activity & Audit Log.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/12_my_activity__ctrl_responsible_akarsh_arora.png"
            ],
            [
                'slug' => "12_my_activity__ctrl_fifo_priority_oldest_first",
                'type' => "control",
                'label' => "FIFO Priority (Oldest First)",
                'desc' => "Interactive \"FIFO Priority (Oldest First)\" button/control inside My Activity & Audit Log (Operations -> My Activity (/myactivity)). Used to trigger \"FIFO Priority (Oldest First)\" within My Activity & Audit Log.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/12_my_activity__ctrl_fifo_priority_oldest_first.png"
            ],
            [
                'slug' => "12_my_activity__ctrl_refresh_bitrix24_cards",
                'type' => "control",
                'label' => "Refresh Bitrix24 cards",
                'desc' => "\"Refresh Bitrix24 cards\" button in My Activity & Audit Log (Operations -> My Activity (/myactivity)). Re-fetches live data from Supabase/APIs to update the displayed metrics and tables.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/12_my_activity__ctrl_refresh_bitrix24_cards.png"
            ],
            [
                'slug' => "12_my_activity__ctrl_lead_integration_links",
                'type' => "control",
                'label' => "Lead Integration Links",
                'desc' => "Interactive \"Lead Integration Links\" button/control inside My Activity & Audit Log (Operations -> My Activity (/myactivity)). Used to trigger \"Lead Integration Links\" within My Activity & Audit Log.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/12_my_activity__ctrl_lead_integration_links.png"
            ],
            [
                'slug' => "12_my_activity__ctrl_board",
                'type' => "control",
                'label' => "Board",
                'desc' => "Interactive \"Board\" button/control inside My Activity & Audit Log (Operations -> My Activity (/myactivity)). Used to trigger \"Board\" within My Activity & Audit Log.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/12_my_activity__ctrl_board.png"
            ],
            [
                'slug' => "12_my_activity__ctrl_list",
                'type' => "control",
                'label' => "List",
                'desc' => "Interactive \"List\" button/control inside My Activity & Audit Log (Operations -> My Activity (/myactivity)). Used to trigger \"List\" within My Activity & Audit Log.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/12_my_activity__ctrl_list.png"
            ],
            [
                'slug' => "12_my_activity__ctrl_search_by_owner_name_project_unit_or_phone_numbe",
                'type' => "control",
                'label' => "Search by owner name, project, unit, or phone number...",
                'desc' => "Text input field \"Search by owner name, project, unit, or phone number...\" inside My Activity & Audit Log (Operations -> My Activity (/myactivity)). Type here to enter \"Search by owner name, project, unit, or phone number...\" or filter matching records.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/12_my_activity__ctrl_search_by_owner_name_project_unit_or_phone_numbe.png"
            ],
            [
                'slug' => "12_my_activity__ctrl_all_stages_50",
                'type' => "control",
                'label' => "All Stages (50)",
                'desc' => "Interactive \"All Stages (50)\" button/control inside My Activity & Audit Log (Operations -> My Activity (/myactivity)). Used to trigger \"All Stages (50)\" within My Activity & Audit Log.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/12_my_activity__ctrl_all_stages_50.png"
            ],
            [
                'slug' => "12_my_activity__ctrl_interested_0",
                'type' => "control",
                'label' => "Interested (0)",
                'desc' => "Interactive \"Interested (0)\" button/control inside My Activity & Audit Log (Operations -> My Activity (/myactivity)). Used to trigger \"Interested (0)\" within My Activity & Audit Log.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/12_my_activity__ctrl_interested_0.png"
            ],
            [
                'slug' => "12_my_activity__ctrl_ready_0",
                'type' => "control",
                'label' => "Ready (0)",
                'desc' => "Interactive \"Ready (0)\" button/control inside My Activity & Audit Log (Operations -> My Activity (/myactivity)). Used to trigger \"Ready (0)\" within My Activity & Audit Log.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/12_my_activity__ctrl_ready_0.png"
            ],
            [
                'slug' => "12_my_activity__ctrl_direct_call",
                'type' => "control",
                'label' => "Direct Call",
                'desc' => "Navigation link \"Direct Call\" inside My Activity & Audit Log (Operations -> My Activity (/myactivity)). Clicking opens the corresponding view or external tool.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/12_my_activity__ctrl_direct_call.png"
            ],
            [
                'slug' => "12_my_activity__ctrl_whatsapp_chat",
                'type' => "control",
                'label' => "WhatsApp Chat",
                'desc' => "\"WhatsApp\" quick-action button in My Activity & Audit Log (Operations -> My Activity (/myactivity)). Opens or initiates a WhatsApp follow-up with the selected owner/lead.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/12_my_activity__ctrl_whatsapp_chat.png"
            ],
            [
                'slug' => "12_my_activity__ctrl_https_wa_me_971508595718",
                'type' => "control",
                'label' => "https://wa.me/971508595718",
                'desc' => "Navigation link \"https://wa.me/971508595718\" inside My Activity & Audit Log (Operations -> My Activity (/myactivity)). Clicking opens the corresponding view or external tool.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/12_my_activity__ctrl_https_wa_me_971508595718.png"
            ],
            [
                'slug' => "12_my_activity__ctrl_https_wa_me_966553740358",
                'type' => "control",
                'label' => "https://wa.me/966553740358",
                'desc' => "Navigation link \"https://wa.me/966553740358\" inside My Activity & Audit Log (Operations -> My Activity (/myactivity)). Clicking opens the corresponding view or external tool.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/12_my_activity__ctrl_https_wa_me_966553740358.png"
            ]
        ]
    ],
    'support_tickets' => [
        'title' => "Support Tickets & Raise a Ticket",
        'path' => "Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket",
        'summary' => "Submit bugs/requests via the Raise a Ticket modal or manage open/resolved support tickets.",
        'screenshots' => [
            [
                'slug' => "13_support_tickets__full",
                'type' => "full_view",
                'label' => "Support Tickets Queue",
                'desc' => "Full-screen view of Support Tickets Queue (Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket). Use this reference to orient users to the overall layout, navigation controls, cards, and action areas of Support Tickets Queue.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/13_support_tickets__full.png"
            ],
            [
                'slug' => "13b_raise_ticket_modal__full",
                'type' => "full_view",
                'label' => "Raise a Support Ticket Modal",
                'desc' => "Full-screen view of Raise a Support Ticket Modal (Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket). Use this reference to orient users to the overall layout, navigation controls, cards, and action areas of Raise a Support Ticket Modal.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/13b_raise_ticket_modal__full.png"
            ],
            [
                'slug' => "13_support_tickets__ctrl_refresh_tickets",
                'type' => "control",
                'label' => "Refresh Tickets",
                'desc' => "\"Refresh Tickets\" button in Support Tickets Queue (Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket). Re-fetches live data from Supabase/APIs to update the displayed metrics and tables.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/13_support_tickets__ctrl_refresh_tickets.png"
            ],
            [
                'slug' => "13_support_tickets__ctrl_raise_a_ticket",
                'type' => "control",
                'label' => "Raise a Ticket",
                'desc' => "Interactive \"Raise a Ticket\" button/control inside Support Tickets Queue (Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket). Used to trigger \"Raise a Ticket\" within Support Tickets Queue.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/13_support_tickets__ctrl_raise_a_ticket.png"
            ],
            [
                'slug' => "13_support_tickets__ctrl_all_0",
                'type' => "control",
                'label' => "All 0",
                'desc' => "Interactive \"All 0\" button/control inside Support Tickets Queue (Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket). Used to trigger \"All 0\" within Support Tickets Queue.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/13_support_tickets__ctrl_all_0.png"
            ],
            [
                'slug' => "13_support_tickets__ctrl_open_0",
                'type' => "control",
                'label' => "Open 0",
                'desc' => "Interactive \"Open 0\" button/control inside Support Tickets Queue (Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket). Used to trigger \"Open 0\" within Support Tickets Queue.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/13_support_tickets__ctrl_open_0.png"
            ],
            [
                'slug' => "13_support_tickets__ctrl_in_progress_0",
                'type' => "control",
                'label' => "In Progress 0",
                'desc' => "Interactive \"In Progress 0\" button/control inside Support Tickets Queue (Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket). Used to trigger \"In Progress 0\" within Support Tickets Queue.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/13_support_tickets__ctrl_in_progress_0.png"
            ],
            [
                'slug' => "13_support_tickets__ctrl_resolved_0",
                'type' => "control",
                'label' => "Resolved 0",
                'desc' => "Interactive \"Resolved 0\" button/control inside Support Tickets Queue (Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket). Used to trigger \"Resolved 0\" within Support Tickets Queue.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/13_support_tickets__ctrl_resolved_0.png"
            ],
            [
                'slug' => "13_support_tickets__ctrl_search_tkt_or_subject",
                'type' => "control",
                'label' => "Search TKT-# or subject...",
                'desc' => "Text input field \"Search TKT-# or subject...\" inside Support Tickets Queue (Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket). Type here to enter \"Search TKT-# or subject...\" or filter matching records.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/13_support_tickets__ctrl_search_tkt_or_subject.png"
            ],
            [
                'slug' => "13_support_tickets__ctrl_all_types_problem_bug_suggestion_data_issue_crm_",
                'type' => "control",
                'label' => "All Types Problem / Bug Suggestion Data Issue CRM / Access",
                'desc' => "Dropdown selector \"All Types Problem / Bug Suggestion Data Issue CRM / Access\" inside Support Tickets Queue (Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket). Click to choose an option for \"All Types Problem / Bug Suggestion Data Issue CRM / Access\".",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/13_support_tickets__ctrl_all_types_problem_bug_suggestion_data_issue_crm_.png"
            ],
            [
                'slug' => "13b_raise_ticket_modal__ctrl_overview",
                'type' => "control",
                'label' => "Overview",
                'desc' => "Interactive \"Overview\" button/control inside Raise a Support Ticket Modal (Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket). Used to trigger \"Overview\" within Raise a Support Ticket Modal.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/13b_raise_ticket_modal__ctrl_overview.png"
            ],
            [
                'slug' => "13b_raise_ticket_modal__ctrl_owners_data",
                'type' => "control",
                'label' => "Owners Data",
                'desc' => "Interactive \"Owners Data\" button/control inside Raise a Support Ticket Modal (Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket). Used to trigger \"Owners Data\" within Raise a Support Ticket Modal.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/13b_raise_ticket_modal__ctrl_owners_data.png"
            ],
            [
                'slug' => "13b_raise_ticket_modal__ctrl_buildings",
                'type' => "control",
                'label' => "Buildings",
                'desc' => "Interactive \"Buildings\" button/control inside Raise a Support Ticket Modal (Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket). Used to trigger \"Buildings\" within Raise a Support Ticket Modal.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/13b_raise_ticket_modal__ctrl_buildings.png"
            ],
            [
                'slug' => "13b_raise_ticket_modal__ctrl_search_engine",
                'type' => "control",
                'label' => "Search Engine",
                'desc' => "Interactive \"Search Engine\" button/control inside Raise a Support Ticket Modal (Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket). Used to trigger \"Search Engine\" within Raise a Support Ticket Modal.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/13b_raise_ticket_modal__ctrl_search_engine.png"
            ],
            [
                'slug' => "13b_raise_ticket_modal__ctrl_transactions",
                'type' => "control",
                'label' => "Transactions",
                'desc' => "Navigation link \"Transactions\" inside Raise a Support Ticket Modal (Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket). Clicking opens the corresponding view or external tool.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/13b_raise_ticket_modal__ctrl_transactions.png"
            ],
            [
                'slug' => "13b_raise_ticket_modal__ctrl_workflows",
                'type' => "control",
                'label' => "Workflows",
                'desc' => "Interactive \"Workflows\" button/control inside Raise a Support Ticket Modal (Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket). Used to trigger \"Workflows\" within Raise a Support Ticket Modal.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/13b_raise_ticket_modal__ctrl_workflows.png"
            ],
            [
                'slug' => "13b_raise_ticket_modal__ctrl_data_cleaning",
                'type' => "control",
                'label' => "Data Cleaning",
                'desc' => "Interactive \"Data Cleaning\" button/control inside Raise a Support Ticket Modal (Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket). Used to trigger \"Data Cleaning\" within Raise a Support Ticket Modal.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/13b_raise_ticket_modal__ctrl_data_cleaning.png"
            ],
            [
                'slug' => "13b_raise_ticket_modal__ctrl_listing_studio",
                'type' => "control",
                'label' => "Listing Studio",
                'desc' => "Interactive \"Listing Studio\" button/control inside Raise a Support Ticket Modal (Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket). Used to trigger \"Listing Studio\" within Raise a Support Ticket Modal.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/13b_raise_ticket_modal__ctrl_listing_studio.png"
            ],
            [
                'slug' => "13b_raise_ticket_modal__ctrl_voice_agent_centre",
                'type' => "control",
                'label' => "Voice Agent Centre",
                'desc' => "Interactive \"Voice Agent Centre\" button/control inside Raise a Support Ticket Modal (Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket). Used to trigger \"Voice Agent Centre\" within Raise a Support Ticket Modal.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/13b_raise_ticket_modal__ctrl_voice_agent_centre.png"
            ],
            [
                'slug' => "13b_raise_ticket_modal__ctrl_ai_agent",
                'type' => "control",
                'label' => "AI Agent",
                'desc' => "Interactive \"AI Agent\" button/control inside Raise a Support Ticket Modal (Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket). Used to trigger \"AI Agent\" within Raise a Support Ticket Modal.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/13b_raise_ticket_modal__ctrl_ai_agent.png"
            ],
            [
                'slug' => "13b_raise_ticket_modal__ctrl_my_activity",
                'type' => "control",
                'label' => "My Activity",
                'desc' => "Interactive \"My Activity\" button/control inside Raise a Support Ticket Modal (Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket). Used to trigger \"My Activity\" within Raise a Support Ticket Modal.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/13b_raise_ticket_modal__ctrl_my_activity.png"
            ],
            [
                'slug' => "13b_raise_ticket_modal__ctrl_support_tickets",
                'type' => "control",
                'label' => "Support Tickets",
                'desc' => "Interactive \"Support Tickets\" button/control inside Raise a Support Ticket Modal (Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket). Used to trigger \"Support Tickets\" within Raise a Support Ticket Modal.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/13b_raise_ticket_modal__ctrl_support_tickets.png"
            ],
            [
                'slug' => "13b_raise_ticket_modal__ctrl_roles",
                'type' => "control",
                'label' => "Roles",
                'desc' => "Interactive \"Roles\" button/control inside Raise a Support Ticket Modal (Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket). Used to trigger \"Roles\" within Raise a Support Ticket Modal.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/13b_raise_ticket_modal__ctrl_roles.png"
            ],
            [
                'slug' => "13b_raise_ticket_modal__ctrl_account_settings",
                'type' => "control",
                'label' => "Account & Settings",
                'desc' => "Interactive \"Account & Settings\" button/control inside Raise a Support Ticket Modal (Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket). Used to trigger \"Account & Settings\" within Raise a Support Ticket Modal.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/13b_raise_ticket_modal__ctrl_account_settings.png"
            ],
            [
                'slug' => "13b_raise_ticket_modal__ctrl_raise_a_ticket",
                'type' => "control",
                'label' => "Raise a Ticket",
                'desc' => "Interactive \"Raise a Ticket\" button/control inside Raise a Support Ticket Modal (Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket). Used to trigger \"Raise a Ticket\" within Raise a Support Ticket Modal.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/13b_raise_ticket_modal__ctrl_raise_a_ticket.png"
            ],
            [
                'slug' => "13b_raise_ticket_modal__ctrl_sign_out",
                'type' => "control",
                'label' => "Sign Out",
                'desc' => "Interactive \"Sign Out\" button/control inside Raise a Support Ticket Modal (Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket). Used to trigger \"Sign Out\" within Raise a Support Ticket Modal.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/13b_raise_ticket_modal__ctrl_sign_out.png"
            ],
            [
                'slug' => "13b_raise_ticket_modal__ctrl_refresh",
                'type' => "control",
                'label' => "Refresh",
                'desc' => "\"Refresh\" button in Raise a Support Ticket Modal (Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket). Re-fetches live data from Supabase/APIs to update the displayed metrics and tables.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/13b_raise_ticket_modal__ctrl_refresh.png"
            ],
            [
                'slug' => "13b_raise_ticket_modal__ctrl_voice_calls_total_calls_0_total_cost_0_00_cost_c",
                'type' => "control",
                'label' => "Voice Calls Total Calls 0 Total Cost $0.00 Cost / Call $0.000",
                'desc' => "Interactive \"Voice Calls Total Calls 0 Total Cost $0.00 Cost / Call $0.000\" button/control inside Raise a Support Ticket Modal (Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket). Used to trigger \"Voice Calls Total Calls 0 Total Cost $0.00 Cost / Call $0.000\" within Raise a Support Ticket Modal.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/13b_raise_ticket_modal__ctrl_voice_calls_total_calls_0_total_cost_0_00_cost_c.png"
            ],
            [
                'slug' => "13b_raise_ticket_modal__ctrl_live_listings",
                'type' => "control",
                'label' => "Live Listings",
                'desc' => "Navigation link \"Live Listings\" inside Raise a Support Ticket Modal (Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket). Clicking opens the corresponding view or external tool.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/13b_raise_ticket_modal__ctrl_live_listings.png"
            ],
            [
                'slug' => "13b_raise_ticket_modal__ctrl_support_tickets_total_0_resolved_0_unresolved_0",
                'type' => "control",
                'label' => "Support Tickets Total 0 Resolved 0 Unresolved 0",
                'desc' => "Interactive \"Support Tickets Total 0 Resolved 0 Unresolved 0\" button/control inside Raise a Support Ticket Modal (Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket). Used to trigger \"Support Tickets Total 0 Resolved 0 Unresolved 0\" within Raise a Support Ticket Modal.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/13b_raise_ticket_modal__ctrl_support_tickets_total_0_resolved_0_unresolved_0.png"
            ],
            [
                'slug' => "13b_raise_ticket_modal__ctrl_dld_transactions_dubai_land_department_market_hi",
                'type' => "control",
                'label' => "DLD Transactions Dubai Land Department market & historical sales analytics.",
                'desc' => "Navigation link \"DLD Transactions Dubai Land Department market & historical sales analytics.\" inside Raise a Support Ticket Modal (Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket). Clicking opens the corresponding view or external tool.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/13b_raise_ticket_modal__ctrl_dld_transactions_dubai_land_department_market_hi.png"
            ],
            [
                'slug' => "13b_raise_ticket_modal__ctrl_view_all_6",
                'type' => "control",
                'label' => "View all (6)",
                'desc' => "Interactive \"View all (6)\" button/control inside Raise a Support Ticket Modal (Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket). Used to trigger \"View all (6)\" within Raise a Support Ticket Modal.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/13b_raise_ticket_modal__ctrl_view_all_6.png"
            ],
            [
                'slug' => "13b_raise_ticket_modal__ctrl_whatsapp",
                'type' => "control",
                'label' => "WhatsApp",
                'desc' => "\"WhatsApp\" quick-action button in Raise a Support Ticket Modal (Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket). Opens or initiates a WhatsApp follow-up with the selected owner/lead.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/13b_raise_ticket_modal__ctrl_whatsapp.png"
            ],
            [
                'slug' => "13b_raise_ticket_modal__ctrl_call",
                'type' => "control",
                'label' => "Call",
                'desc' => "\"Call\" action button in Raise a Support Ticket Modal (Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket). Initiates or views outbound call details for the selected lead/owner.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/13b_raise_ticket_modal__ctrl_call.png"
            ],
            [
                'slug' => "13b_raise_ticket_modal__ctrl_done",
                'type' => "control",
                'label' => "Done",
                'desc' => "\"Done\" action button on an Immediate Action Required card in Overview (Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket). Marks the callback/follow-up item as handled.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/13b_raise_ticket_modal__ctrl_done.png"
            ],
            [
                'slug' => "13b_raise_ticket_modal__ctrl_raise",
                'type' => "control",
                'label' => "Raise",
                'desc' => "Interactive \"Raise\" button/control inside Raise a Support Ticket Modal (Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket). Used to trigger \"Raise\" within Raise a Support Ticket Modal.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/13b_raise_ticket_modal__ctrl_raise.png"
            ],
            [
                'slug' => "13b_raise_ticket_modal__ctrl_inbox",
                'type' => "control",
                'label' => "Inbox",
                'desc' => "Interactive \"Inbox\" button/control inside Raise a Support Ticket Modal (Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket). Used to trigger \"Inbox\" within Raise a Support Ticket Modal.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/13b_raise_ticket_modal__ctrl_inbox.png"
            ],
            [
                'slug' => "13b_raise_ticket_modal__ctrl_studio",
                'type' => "control",
                'label' => "Studio",
                'desc' => "Interactive \"Studio\" button/control inside Raise a Support Ticket Modal (Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket). Used to trigger \"Studio\" within Raise a Support Ticket Modal.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/13b_raise_ticket_modal__ctrl_studio.png"
            ],
            [
                'slug' => "13b_raise_ticket_modal__ctrl_close",
                'type' => "control",
                'label' => "Close",
                'desc' => "Interactive \"Close\" button/control inside Raise a Support Ticket Modal (Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket). Used to trigger \"Close\" within Raise a Support Ticket Modal.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/13b_raise_ticket_modal__ctrl_close.png"
            ],
            [
                'slug' => "13b_raise_ticket_modal__ctrl_problem_bug",
                'type' => "control",
                'label' => "Problem / Bug",
                'desc' => "Interactive \"Problem / Bug\" button/control inside Raise a Support Ticket Modal (Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket). Used to trigger \"Problem / Bug\" within Raise a Support Ticket Modal.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/13b_raise_ticket_modal__ctrl_problem_bug.png"
            ],
            [
                'slug' => "13b_raise_ticket_modal__ctrl_suggestion",
                'type' => "control",
                'label' => "Suggestion",
                'desc' => "Interactive \"Suggestion\" button/control inside Raise a Support Ticket Modal (Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket). Used to trigger \"Suggestion\" within Raise a Support Ticket Modal.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/13b_raise_ticket_modal__ctrl_suggestion.png"
            ],
            [
                'slug' => "13b_raise_ticket_modal__ctrl_data_issue",
                'type' => "control",
                'label' => "Data Issue",
                'desc' => "Interactive \"Data Issue\" button/control inside Raise a Support Ticket Modal (Operations -> Support Tickets (/tickets) or Sidebar -> Raise a Ticket). Used to trigger \"Data Issue\" within Raise a Support Ticket Modal.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/13b_raise_ticket_modal__ctrl_data_issue.png"
            ]
        ]
    ],
    'roles' => [
        'title' => "Roles & Team Permissions",
        'path' => "Admin -> Roles (/roles)",
        'summary' => "Manage Superadmin, Admin, Agent, and custom roles, section permissions, and team members.",
        'screenshots' => [
            [
                'slug' => "14_roles__full",
                'type' => "full_view",
                'label' => "Roles & Team Permissions Management",
                'desc' => "Full-screen view of Roles & Team Permissions Management (Admin -> Roles (/roles)). Use this reference to orient users to the overall layout, navigation controls, cards, and action areas of Roles & Team Permissions Management.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/14_roles__full.png"
            ],
            [
                'slug' => "14_roles__ctrl_add_account",
                'type' => "control",
                'label' => "Add Account",
                'desc' => "Interactive \"Add Account\" button/control inside Roles & Team Permissions Management (Admin -> Roles (/roles)). Used to trigger \"Add Account\" within Roles & Team Permissions Management.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/14_roles__ctrl_add_account.png"
            ],
            [
                'slug' => "14_roles__ctrl_user_accounts_33",
                'type' => "control",
                'label' => "User Accounts (33)",
                'desc' => "Interactive \"User Accounts (33)\" button/control inside Roles & Team Permissions Management (Admin -> Roles (/roles)). Used to trigger \"User Accounts (33)\" within Roles & Team Permissions Management.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/14_roles__ctrl_user_accounts_33.png"
            ],
            [
                'slug' => "14_roles__ctrl_feature_access_permissions",
                'type' => "control",
                'label' => "Feature Access & Permissions",
                'desc' => "Interactive \"Feature Access & Permissions\" button/control inside Roles & Team Permissions Management (Admin -> Roles (/roles)). Used to trigger \"Feature Access & Permissions\" within Roles & Team Permissions Management.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/14_roles__ctrl_feature_access_permissions.png"
            ],
            [
                'slug' => "14_roles__ctrl_force_logout_all_agents",
                'type' => "control",
                'label' => "Force Logout All Agents",
                'desc' => "Interactive \"Force Logout All Agents\" button/control inside Roles & Team Permissions Management (Admin -> Roles (/roles)). Used to trigger \"Force Logout All Agents\" within Roles & Team Permissions Management.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/14_roles__ctrl_force_logout_all_agents.png"
            ],
            [
                'slug' => "14_roles__ctrl_refresh",
                'type' => "control",
                'label' => "Refresh",
                'desc' => "\"Refresh\" button in Roles & Team Permissions Management (Admin -> Roles (/roles)). Re-fetches live data from Supabase/APIs to update the displayed metrics and tables.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/14_roles__ctrl_refresh.png"
            ],
            [
                'slug' => "14_roles__ctrl_show_password_auto_hides_in_10s",
                'type' => "control",
                'label' => "Show Password (auto-hides in 10s)",
                'desc' => "Interactive \"Show Password (auto-hides in 10s)\" button/control inside Roles & Team Permissions Management (Admin -> Roles (/roles)). Used to trigger \"Show Password (auto-hides in 10s)\" within Roles & Team Permissions Management.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/14_roles__ctrl_show_password_auto_hides_in_10s.png"
            ],
            [
                'slug' => "14_roles__ctrl_admin_agent_super_admin",
                'type' => "control",
                'label' => "Admin Agent Super Admin",
                'desc' => "Dropdown selector \"Admin Agent Super Admin\" inside Roles & Team Permissions Management (Admin -> Roles (/roles)). Click to choose an option for \"Admin Agent Super Admin\".",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/14_roles__ctrl_admin_agent_super_admin.png"
            ],
            [
                'slug' => "14_roles__ctrl_view_as_preview_dashboard_as_melanie_simsiman",
                'type' => "control",
                'label' => "View As: Preview dashboard as Melanie Simsiman",
                'desc' => "Interactive \"View As: Preview dashboard as Melanie Simsiman\" button/control inside Roles & Team Permissions Management (Admin -> Roles (/roles)). Used to trigger \"View As: Preview dashboard as Melanie Simsiman\" within Roles & Team Permissions Management.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/14_roles__ctrl_view_as_preview_dashboard_as_melanie_simsiman.png"
            ],
            [
                'slug' => "14_roles__ctrl_force_logout_melanie_simsiman",
                'type' => "control",
                'label' => "Force logout Melanie Simsiman",
                'desc' => "Interactive \"Force logout Melanie Simsiman\" button/control inside Roles & Team Permissions Management (Admin -> Roles (/roles)). Used to trigger \"Force logout Melanie Simsiman\" within Roles & Team Permissions Management.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/14_roles__ctrl_force_logout_melanie_simsiman.png"
            ],
            [
                'slug' => "14_roles__ctrl_remove_user_account",
                'type' => "control",
                'label' => "Remove User Account",
                'desc' => "Interactive \"Remove User Account\" button/control inside Roles & Team Permissions Management (Admin -> Roles (/roles)). Used to trigger \"Remove User Account\" within Roles & Team Permissions Management.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/14_roles__ctrl_remove_user_account.png"
            ],
            [
                'slug' => "14_roles__ctrl_view_as_preview_dashboard_as_akarsh_arora",
                'type' => "control",
                'label' => "View As: Preview dashboard as Akarsh Arora",
                'desc' => "Interactive \"View As: Preview dashboard as Akarsh Arora\" button/control inside Roles & Team Permissions Management (Admin -> Roles (/roles)). Used to trigger \"View As: Preview dashboard as Akarsh Arora\" within Roles & Team Permissions Management.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/14_roles__ctrl_view_as_preview_dashboard_as_akarsh_arora.png"
            ],
            [
                'slug' => "14_roles__ctrl_force_logout_akarsh_arora",
                'type' => "control",
                'label' => "Force logout Akarsh Arora",
                'desc' => "Interactive \"Force logout Akarsh Arora\" button/control inside Roles & Team Permissions Management (Admin -> Roles (/roles)). Used to trigger \"Force logout Akarsh Arora\" within Roles & Team Permissions Management.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/14_roles__ctrl_force_logout_akarsh_arora.png"
            ],
            [
                'slug' => "14_roles__ctrl_view_as_preview_dashboard_as_rishi",
                'type' => "control",
                'label' => "View As: Preview dashboard as Rishi",
                'desc' => "Interactive \"View As: Preview dashboard as Rishi\" button/control inside Roles & Team Permissions Management (Admin -> Roles (/roles)). Used to trigger \"View As: Preview dashboard as Rishi\" within Roles & Team Permissions Management.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/14_roles__ctrl_view_as_preview_dashboard_as_rishi.png"
            ],
            [
                'slug' => "14_roles__ctrl_force_logout_rishi",
                'type' => "control",
                'label' => "Force logout Rishi",
                'desc' => "Interactive \"Force logout Rishi\" button/control inside Roles & Team Permissions Management (Admin -> Roles (/roles)). Used to trigger \"Force logout Rishi\" within Roles & Team Permissions Management.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/14_roles__ctrl_force_logout_rishi.png"
            ],
            [
                'slug' => "14_roles__ctrl_view_as_preview_dashboard_as_angel",
                'type' => "control",
                'label' => "View As: Preview dashboard as Angel",
                'desc' => "Interactive \"View As: Preview dashboard as Angel\" button/control inside Roles & Team Permissions Management (Admin -> Roles (/roles)). Used to trigger \"View As: Preview dashboard as Angel\" within Roles & Team Permissions Management.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/14_roles__ctrl_view_as_preview_dashboard_as_angel.png"
            ],
            [
                'slug' => "14_roles__ctrl_force_logout_angel",
                'type' => "control",
                'label' => "Force logout Angel",
                'desc' => "Interactive \"Force logout Angel\" button/control inside Roles & Team Permissions Management (Admin -> Roles (/roles)). Used to trigger \"Force logout Angel\" within Roles & Team Permissions Management.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/14_roles__ctrl_force_logout_angel.png"
            ],
            [
                'slug' => "14_roles__ctrl_view_as_preview_dashboard_as_mayannk_agarwal",
                'type' => "control",
                'label' => "View As: Preview dashboard as Mayannk Agarwal",
                'desc' => "Interactive \"View As: Preview dashboard as Mayannk Agarwal\" button/control inside Roles & Team Permissions Management (Admin -> Roles (/roles)). Used to trigger \"View As: Preview dashboard as Mayannk Agarwal\" within Roles & Team Permissions Management.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/14_roles__ctrl_view_as_preview_dashboard_as_mayannk_agarwal.png"
            ],
            [
                'slug' => "14_roles__ctrl_force_logout_mayannk_agarwal",
                'type' => "control",
                'label' => "Force logout Mayannk Agarwal",
                'desc' => "Interactive \"Force logout Mayannk Agarwal\" button/control inside Roles & Team Permissions Management (Admin -> Roles (/roles)). Used to trigger \"Force logout Mayannk Agarwal\" within Roles & Team Permissions Management.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/14_roles__ctrl_force_logout_mayannk_agarwal.png"
            ],
            [
                'slug' => "14_roles__ctrl_view_as_preview_dashboard_as_jayanta",
                'type' => "control",
                'label' => "View As: Preview dashboard as Jayanta",
                'desc' => "Interactive \"View As: Preview dashboard as Jayanta\" button/control inside Roles & Team Permissions Management (Admin -> Roles (/roles)). Used to trigger \"View As: Preview dashboard as Jayanta\" within Roles & Team Permissions Management.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/14_roles__ctrl_view_as_preview_dashboard_as_jayanta.png"
            ],
            [
                'slug' => "14_roles__ctrl_force_logout_jayanta",
                'type' => "control",
                'label' => "Force logout Jayanta",
                'desc' => "Interactive \"Force logout Jayanta\" button/control inside Roles & Team Permissions Management (Admin -> Roles (/roles)). Used to trigger \"Force logout Jayanta\" within Roles & Team Permissions Management.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/14_roles__ctrl_force_logout_jayanta.png"
            ],
            [
                'slug' => "14_roles__ctrl_view_as_preview_dashboard_as_samuel",
                'type' => "control",
                'label' => "View As: Preview dashboard as Samuel",
                'desc' => "Interactive \"View As: Preview dashboard as Samuel\" button/control inside Roles & Team Permissions Management (Admin -> Roles (/roles)). Used to trigger \"View As: Preview dashboard as Samuel\" within Roles & Team Permissions Management.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/14_roles__ctrl_view_as_preview_dashboard_as_samuel.png"
            ],
            [
                'slug' => "14_roles__ctrl_force_logout_samuel",
                'type' => "control",
                'label' => "Force logout Samuel",
                'desc' => "Interactive \"Force logout Samuel\" button/control inside Roles & Team Permissions Management (Admin -> Roles (/roles)). Used to trigger \"Force logout Samuel\" within Roles & Team Permissions Management.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/14_roles__ctrl_force_logout_samuel.png"
            ],
            [
                'slug' => "14_roles__ctrl_view_as_preview_dashboard_as_jarrie",
                'type' => "control",
                'label' => "View As: Preview dashboard as Jarrie",
                'desc' => "Interactive \"View As: Preview dashboard as Jarrie\" button/control inside Roles & Team Permissions Management (Admin -> Roles (/roles)). Used to trigger \"View As: Preview dashboard as Jarrie\" within Roles & Team Permissions Management.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/14_roles__ctrl_view_as_preview_dashboard_as_jarrie.png"
            ],
            [
                'slug' => "14_roles__ctrl_force_logout_jarrie",
                'type' => "control",
                'label' => "Force logout Jarrie",
                'desc' => "Interactive \"Force logout Jarrie\" button/control inside Roles & Team Permissions Management (Admin -> Roles (/roles)). Used to trigger \"Force logout Jarrie\" within Roles & Team Permissions Management.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/14_roles__ctrl_force_logout_jarrie.png"
            ]
        ]
    ],
    'settings' => [
        'title' => "Account & Settings",
        'path' => "Admin -> Account & Settings (/settings)",
        'summary' => "View profile, Change Password (current, new, confirm), open Connected Tools, and Sign Out.",
        'screenshots' => [
            [
                'slug' => "15_settings__full",
                'type' => "full_view",
                'label' => "Account & Settings",
                'desc' => "Full-screen view of Account & Settings (Admin -> Account & Settings (/settings)). Use this reference to orient users to the overall layout, navigation controls, cards, and action areas of Account & Settings.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/15_settings__full.png"
            ],
            [
                'slug' => "15b_settings_password__full",
                'type' => "full_view",
                'label' => "Account Settings - Change Password Form",
                'desc' => "Full-screen view of Account Settings Change Password Form (Admin -> Account & Settings (/settings)). Use this reference to orient users to the overall layout, navigation controls, cards, and action areas of Account Settings Change Password Form.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/15b_settings_password__full.png"
            ],
            [
                'slug' => "15_settings__ctrl_manage_roles_team",
                'type' => "control",
                'label' => "Manage Roles & Team",
                'desc' => "Interactive \"Manage Roles & Team\" button/control inside Account & Settings (Admin -> Account & Settings (/settings)). Used to trigger \"Manage Roles & Team\" within Account & Settings.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/15_settings__ctrl_manage_roles_team.png"
            ],
            [
                'slug' => "15_settings__ctrl_save_settings",
                'type' => "control",
                'label' => "Save Settings",
                'desc' => "Interactive \"Save Settings\" button/control inside Account & Settings (Admin -> Account & Settings (/settings)). Used to trigger \"Save Settings\" within Account & Settings.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/15_settings__ctrl_save_settings.png"
            ],
            [
                'slug' => "15_settings__ctrl_change_password",
                'type' => "control",
                'label' => "Change Password",
                'desc' => "\"Change Password\" trigger button inside the Security & Password card of Account & Settings (Admin -> Account & Settings (/settings)). Expands the password update form requiring Current Password, New Password, and Confirm New Password.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/15_settings__ctrl_change_password.png"
            ],
            [
                'slug' => "15_settings__ctrl_edit",
                'type' => "control",
                'label' => "Edit",
                'desc' => "Interactive \"Edit\" button/control inside Account & Settings (Admin -> Account & Settings (/settings)). Used to trigger \"Edit\" within Account & Settings.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/15_settings__ctrl_edit.png"
            ],
            [
                'slug' => "15_settings__ctrl_sign_out_from_dashboard",
                'type' => "control",
                'label' => "Sign Out from Dashboard",
                'desc' => "Interactive \"Sign Out from Dashboard\" button/control inside Account & Settings (Admin -> Account & Settings (/settings)). Used to trigger \"Sign Out from Dashboard\" within Account & Settings.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/15_settings__ctrl_sign_out_from_dashboard.png"
            ],
            [
                'slug' => "15b_settings_password__ctrl_manage_roles_team",
                'type' => "control",
                'label' => "Manage Roles & Team",
                'desc' => "Interactive \"Manage Roles & Team\" button/control inside Account Settings Change Password Form (Admin -> Account & Settings (/settings)). Used to trigger \"Manage Roles & Team\" within Account Settings Change Password Form.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/15b_settings_password__ctrl_manage_roles_team.png"
            ],
            [
                'slug' => "15b_settings_password__ctrl_save_settings",
                'type' => "control",
                'label' => "Save Settings",
                'desc' => "Interactive \"Save Settings\" button/control inside Account Settings Change Password Form (Admin -> Account & Settings (/settings)). Used to trigger \"Save Settings\" within Account Settings Change Password Form.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/15b_settings_password__ctrl_save_settings.png"
            ],
            [
                'slug' => "15b_settings_password__ctrl_cancel",
                'type' => "control",
                'label' => "Cancel",
                'desc' => "Interactive \"Cancel\" button/control inside Account Settings Change Password Form (Admin -> Account & Settings (/settings)). Used to trigger \"Cancel\" within Account Settings Change Password Form.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/15b_settings_password__ctrl_cancel.png"
            ],
            [
                'slug' => "15b_settings_password__ctrl_enter_new_password",
                'type' => "control",
                'label' => "Enter new password",
                'desc' => "Text input field \"Enter new password\" inside Account Settings Change Password Form (Admin -> Account & Settings (/settings)). Type here to enter \"Enter new password\" or filter matching records.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/15b_settings_password__ctrl_enter_new_password.png"
            ],
            [
                'slug' => "15b_settings_password__ctrl_re_enter_new_password",
                'type' => "control",
                'label' => "Re-enter new password",
                'desc' => "Text input field \"Re-enter new password\" inside Account Settings Change Password Form (Admin -> Account & Settings (/settings)). Type here to enter \"Re-enter new password\" or filter matching records.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/15b_settings_password__ctrl_re_enter_new_password.png"
            ],
            [
                'slug' => "15b_settings_password__ctrl_save_new_password",
                'type' => "control",
                'label' => "Save New Password",
                'desc' => "\"Save New Password\" submit button in Account & Settings (Admin -> Account & Settings (/settings)). Verifies the current password and updates the user's password in Supabase.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/15b_settings_password__ctrl_save_new_password.png"
            ],
            [
                'slug' => "15b_settings_password__ctrl_sign_out_from_dashboard",
                'type' => "control",
                'label' => "Sign Out from Dashboard",
                'desc' => "Interactive \"Sign Out from Dashboard\" button/control inside Account Settings Change Password Form (Admin -> Account & Settings (/settings)). Used to trigger \"Sign Out from Dashboard\" within Account Settings Change Password Form.",
                'url' => "https://qgxgtavkovqklijfpnfl.supabase.co/storage/v1/object/public/dashboard-guide/15b_settings_password__ctrl_sign_out_from_dashboard.png"
            ]
        ]
    ]
];
    }

    public static function getDomain(string $domain): ?array {
        $all = self::getDomains();
        $key = strtolower(trim($domain));
        return $all[$key] ?? null;
    }

    public static function listDomainNames(): array {
        return array_keys(self::getDomains());
    }
}
