-- AcadServ2027 Normalized 3NF Schema (34 Tables) - SQLite3 Fallback Engine
PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS as27_project_settings (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    setting_key TEXT NOT NULL UNIQUE,
    setting_group TEXT NOT NULL DEFAULT 'project_meta',
    value_text TEXT NULL,
    value_json TEXT NULL,
    description_th TEXT NULL,
    updated_by INTEGER NULL,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS as27_communities (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    code TEXT NOT NULL UNIQUE,
    name_th TEXT NOT NULL,
    moo TEXT NOT NULL DEFAULT '',
    subdistrict TEXT NOT NULL DEFAULT '',
    district TEXT NOT NULL DEFAULT '',
    province TEXT NOT NULL DEFAULT '',
    mou_partner_name TEXT NOT NULL DEFAULT '',
    mou_signed_date TEXT NULL,
    target_farmers INTEGER NOT NULL DEFAULT 30,
    center_lat REAL NULL,
    center_lng REAL NULL,
    is_active INTEGER NOT NULL DEFAULT 1,
    deleted_at DATETIME NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS as27_community_enterprises (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    community_id INTEGER NOT NULL REFERENCES as27_communities(id),
    name_th TEXT NOT NULL,
    registration_no TEXT NULL,
    target_households INTEGER NOT NULL DEFAULT 15,
    target_bionplus_batches INTEGER NOT NULL DEFAULT 3,
    is_active INTEGER NOT NULL DEFAULT 1,
    deleted_at DATETIME NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS as27_target_groups (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    group_code TEXT NOT NULL UNIQUE,
    name_th TEXT NOT NULL,
    group_type TEXT NOT NULL DEFAULT 'farmer',
    community_id INTEGER NULL REFERENCES as27_communities(id),
    enterprise_id INTEGER NULL REFERENCES as27_community_enterprises(id),
    course_code TEXT NULL,
    target_count INTEGER NOT NULL DEFAULT 0,
    dedup_parent_group_id INTEGER NULL REFERENCES as27_target_groups(id) ON DELETE SET NULL,
    is_active INTEGER NOT NULL DEFAULT 1,
    deleted_at DATETIME NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS as27_users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT NOT NULL UNIQUE,
    full_name TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'farmer',
    phone TEXT NULL,
    email TEXT NULL UNIQUE,
    password_hash TEXT NULL,
    pin_hash TEXT NULL,
    community_id INTEGER NULL REFERENCES as27_communities(id),
    enterprise_id INTEGER NULL REFERENCES as27_community_enterprises(id),
    target_group_id INTEGER NULL REFERENCES as27_target_groups(id) ON DELETE SET NULL,
    is_enterprise_member INTEGER NOT NULL DEFAULT 0,
    student_id TEXT NULL,
    student_major TEXT NULL,
    pdpa_consent_accepted INTEGER NOT NULL DEFAULT 0,
    pdpa_consent_at DATETIME NULL,
    is_active INTEGER NOT NULL DEFAULT 1,
    deleted_at DATETIME NULL,
    last_login_at DATETIME NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS as27_user_sessions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL REFERENCES as27_users(id) ON DELETE CASCADE,
    token_hash TEXT NOT NULL UNIQUE,
    device_info TEXT NULL,
    ip_address TEXT NULL,
    expires_at DATETIME NOT NULL,
    revoked_at DATETIME NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS as27_team_profiles (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    slug TEXT NOT NULL UNIQUE,
    user_id INTEGER NULL UNIQUE REFERENCES as27_users(id) ON DELETE SET NULL,
    name_th TEXT NOT NULL,
    name_en TEXT NULL,
    project_role TEXT NOT NULL,
    leqs_sphere TEXT NOT NULL,
    department TEXT NOT NULL,
    faculty TEXT NOT NULL DEFAULT 'คณะวิทยาศาสตร์และเทคโนโลยี มหาวิทยาลัยราชภัฏรำไพพรรณี',
    accent_color TEXT NOT NULL DEFAULT '#10b981',
    photo_path TEXT NOT NULL,
    bio TEXT NULL,
    research_areas_json TEXT NULL,
    display_order INTEGER NOT NULL DEFAULT 1,
    is_active INTEGER NOT NULL DEFAULT 1,
    deleted_at DATETIME NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS as27_activities (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    activity_code TEXT NOT NULL UNIQUE,
    activity_no INTEGER NOT NULL DEFAULT 1,
    title_th TEXT NOT NULL,
    description_th TEXT NULL,
    community_id INTEGER NULL REFERENCES as27_communities(id),
    start_datetime DATETIME NOT NULL,
    end_datetime DATETIME NOT NULL,
    venue TEXT NULL,
    capacity INTEGER NOT NULL DEFAULT 30,
    waitlist_enabled INTEGER NOT NULL DEFAULT 1,
    registration_open_at DATETIME NULL,
    registration_close_at DATETIME NULL,
    custom_form_schema_json TEXT NULL,
    qr_checkin_token TEXT NOT NULL UNIQUE,
    is_public INTEGER NOT NULL DEFAULT 1,
    status TEXT NOT NULL DEFAULT 'open',
    is_active INTEGER NOT NULL DEFAULT 1,
    deleted_at DATETIME NULL,
    created_by INTEGER NULL REFERENCES as27_users(id),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS as27_pr_announcements (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    slug TEXT NOT NULL UNIQUE,
    activity_id INTEGER NULL REFERENCES as27_activities(id) ON DELETE SET NULL,
    title_th TEXT NOT NULL,
    summary_th TEXT NULL,
    body_html TEXT NOT NULL,
    category TEXT NOT NULL DEFAULT 'news',
    cover_image_path TEXT NULL,
    qr_share_token TEXT NOT NULL UNIQUE,
    publish_status TEXT NOT NULL DEFAULT 'published',
    published_at DATETIME NULL,
    is_pinned INTEGER NOT NULL DEFAULT 0,
    is_active INTEGER NOT NULL DEFAULT 1,
    deleted_at DATETIME NULL,
    created_by INTEGER NULL REFERENCES as27_users(id),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS as27_media_gallery (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    announcement_id INTEGER NULL REFERENCES as27_pr_announcements(id) ON DELETE CASCADE,
    activity_id INTEGER NULL REFERENCES as27_activities(id) ON DELETE CASCADE,
    field_event_id INTEGER NULL,
    media_type TEXT NOT NULL DEFAULT 'photo',
    file_path TEXT NOT NULL,
    caption_th TEXT NULL,
    sort_order INTEGER NOT NULL DEFAULT 0,
    is_public INTEGER NOT NULL DEFAULT 1,
    uploaded_by INTEGER NULL REFERENCES as27_users(id),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS as27_activity_registrations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    activity_id INTEGER NOT NULL REFERENCES as27_activities(id) ON DELETE CASCADE,
    user_id INTEGER NULL REFERENCES as27_users(id) ON DELETE SET NULL,
    applicant_name TEXT NOT NULL,
    phone TEXT NOT NULL,
    community_id INTEGER NULL REFERENCES as27_communities(id),
    target_group_id INTEGER NULL REFERENCES as27_target_groups(id) ON DELETE SET NULL,
    is_enterprise_member INTEGER NOT NULL DEFAULT 0,
    dedup_key TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'approved',
    qr_ticket_token TEXT NOT NULL UNIQUE,
    answers_json TEXT NULL,
    notes TEXT NULL,
    pdpa_consent_accepted INTEGER NOT NULL DEFAULT 1,
    approved_by INTEGER NULL REFERENCES as27_users(id),
    approved_at DATETIME NULL,
    checked_in_at DATETIME NULL,
    is_active INTEGER NOT NULL DEFAULT 1,
    deleted_at DATETIME NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(activity_id, dedup_key)
);

CREATE TABLE IF NOT EXISTS as27_field_events (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    activity_id INTEGER NULL REFERENCES as27_activities(id) ON DELETE SET NULL,
    community_id INTEGER NOT NULL REFERENCES as27_communities(id),
    title_th TEXT NOT NULL,
    event_date TEXT NOT NULL,
    venue TEXT NULL,
    gps_lat REAL NULL,
    gps_lng REAL NULL,
    geofence_radius_m INTEGER NOT NULL DEFAULT 500,
    qr_checkin_token TEXT NOT NULL UNIQUE,
    lead_user_id INTEGER NULL REFERENCES as27_users(id),
    status TEXT NOT NULL DEFAULT 'scheduled',
    is_active INTEGER NOT NULL DEFAULT 1,
    deleted_at DATETIME NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS as27_field_checkins (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    field_event_id INTEGER NOT NULL REFERENCES as27_field_events(id) ON DELETE CASCADE,
    user_id INTEGER NULL REFERENCES as27_users(id) ON DELETE SET NULL,
    registration_id INTEGER NULL REFERENCES as27_activity_registrations(id) ON DELETE SET NULL,
    checkin_method TEXT NOT NULL DEFAULT 'qr_scan',
    gps_lat REAL NULL,
    gps_lng REAL NULL,
    photo_path TEXT NULL,
    checked_in_by INTEGER NULL,
    checked_in_at DATETIME NOT NULL,
    client_uuid TEXT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS as27_dynamic_form_templates (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    form_code TEXT NOT NULL UNIQUE,
    title_th TEXT NOT NULL,
    module_type TEXT NOT NULL DEFAULT 'custom',
    schema_json TEXT NOT NULL,
    version INTEGER NOT NULL DEFAULT 1,
    is_active INTEGER NOT NULL DEFAULT 1,
    deleted_at DATETIME NULL,
    created_by INTEGER NULL REFERENCES as27_users(id),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS as27_dynamic_form_submissions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    template_id INTEGER NOT NULL REFERENCES as27_dynamic_form_templates(id),
    field_event_id INTEGER NULL REFERENCES as27_field_events(id) ON DELETE SET NULL,
    community_id INTEGER NULL REFERENCES as27_communities(id),
    target_group_id INTEGER NULL REFERENCES as27_target_groups(id) ON DELETE SET NULL,
    submitted_by INTEGER NOT NULL REFERENCES as27_users(id),
    payload_json TEXT NOT NULL,
    gps_lat REAL NULL,
    gps_lng REAL NULL,
    photo_paths_json TEXT NULL,
    client_uuid TEXT NULL UNIQUE,
    submitted_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS as27_durian_plots (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    plot_code TEXT NOT NULL UNIQUE,
    farmer_id INTEGER NOT NULL REFERENCES as27_users(id),
    community_id INTEGER NOT NULL REFERENCES as27_communities(id),
    plot_name TEXT NOT NULL,
    area_rai REAL NOT NULL DEFAULT 1.0,
    tree_count INTEGER NOT NULL DEFAULT 20,
    avg_tree_age_years REAL NOT NULL DEFAULT 7.0,
    cultivar TEXT NOT NULL DEFAULT 'หมอนทอง',
    phenological_stage TEXT NOT NULL DEFAULT 'S1_RECOVERY',
    baseline_chem_n_kg_per_rai REAL NULL,
    baseline_chem_cost_per_rai REAL NULL,
    gps_lat REAL NULL,
    gps_lng REAL NULL,
    client_uuid TEXT NULL UNIQUE,
    is_active INTEGER NOT NULL DEFAULT 1,
    deleted_at DATETIME NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS as27_soil_leaf_analyses (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    plot_id INTEGER NOT NULL REFERENCES as27_durian_plots(id) ON DELETE CASCADE,
    sample_code TEXT NULL UNIQUE,
    source_type TEXT NOT NULL DEFAULT 'field_soil_kit',
    sampled_date TEXT NOT NULL,
    soil_n_mg_kg REAL NULL,
    soil_p_mg_kg REAL NULL,
    soil_k_mg_kg REAL NULL,
    soil_om_pct REAL NULL,
    soil_ph REAL NULL,
    leaf_n_pct REAL NULL,
    rhizosphere_cfu_log10 REAL NULL,
    recorded_by INTEGER NOT NULL REFERENCES as27_users(id),
    client_uuid TEXT NULL UNIQUE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS as27_ai_recommendations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    plot_id INTEGER NULL REFERENCES as27_durian_plots(id) ON DELETE SET NULL,
    analysis_id INTEGER NULL REFERENCES as27_soil_leaf_analyses(id) ON DELETE SET NULL,
    model_version TEXT NOT NULL DEFAULT 'hybrid-v1.0',
    phenological_stage TEXT NOT NULL,
    rec_n_kg_per_tree REAL NOT NULL,
    rec_p2o5_kg_per_tree REAL NOT NULL,
    rec_k2o_kg_per_tree REAL NOT NULL,
    rec_formula_text TEXT NOT NULL,
    bionplus_dosage_ml_per_tree REAL NOT NULL,
    n_reduction_pct REAL NOT NULL,
    est_cost_saving_pct REAL NOT NULL,
    est_cost_saving_thb_per_rai REAL NOT NULL,
    ph_om_advisory TEXT NULL,
    guardrail_flags TEXT NULL,
    confidence_score REAL NOT NULL DEFAULT 0.9,
    input_snapshot_json TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS as27_fertilizer_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    plot_id INTEGER NOT NULL REFERENCES as27_durian_plots(id) ON DELETE CASCADE,
    recommendation_id INTEGER NULL REFERENCES as27_ai_recommendations(id) ON DELETE SET NULL,
    log_type TEXT NOT NULL DEFAULT 'purchase',
    action_date TEXT NOT NULL,
    fertilizer_name TEXT NOT NULL,
    is_biofertilizer INTEGER NOT NULL DEFAULT 0,
    quantity_kg_or_l REAL NOT NULL,
    n_element_kg REAL NULL,
    total_cost_thb REAL NOT NULL DEFAULT 0.0,
    receipt_photo_path TEXT NULL,
    verified_by INTEGER NULL REFERENCES as27_users(id),
    verified_at DATETIME NULL,
    recorded_by INTEGER NOT NULL REFERENCES as27_users(id),
    client_uuid TEXT NULL UNIQUE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS as27_bionplus_batches (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    batch_code TEXT NOT NULL UNIQUE,
    qr_token TEXT NOT NULL UNIQUE,
    producer_type TEXT NOT NULL,
    enterprise_id INTEGER NULL REFERENCES as27_community_enterprises(id),
    strain_formula TEXT NOT NULL DEFAULT 'consortium_pnd23_snd33',
    medium_type TEXT NOT NULL DEFAULT 'Modified Molasses Medium',
    sets_produced INTEGER NOT NULL DEFAULT 0,
    volume_liters REAL NOT NULL DEFAULT 0.0,
    production_date TEXT NOT NULL,
    expiry_date TEXT NOT NULL,
    qc_status TEXT NOT NULL DEFAULT 'pending',
    produced_by INTEGER NOT NULL REFERENCES as27_users(id),
    notes TEXT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS as27_bionplus_qc_tests (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    batch_id INTEGER NOT NULL REFERENCES as27_bionplus_batches(id) ON DELETE CASCADE,
    test_code TEXT NOT NULL UNIQUE,
    test_date TEXT NOT NULL,
    viable_cfu_per_ml REAL NOT NULL,
    ammonium_mg_l REAL NOT NULL,
    contamination_free INTEGER NOT NULL DEFAULT 1,
    biosafety_verified INTEGER NOT NULL DEFAULT 1,
    shelf_life_days INTEGER NULL,
    ph_value REAL NULL,
    overall_pass INTEGER NOT NULL,
    tester_id INTEGER NOT NULL REFERENCES as27_users(id),
    lab_report_path TEXT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS as27_bionplus_distributions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    batch_id INTEGER NOT NULL REFERENCES as27_bionplus_batches(id),
    recipient_user_id INTEGER NOT NULL REFERENCES as27_users(id),
    purpose TEXT NOT NULL,
    sets_issued INTEGER NOT NULL,
    issued_date TEXT NOT NULL,
    issued_by INTEGER NOT NULL REFERENCES as27_users(id),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS as27_rcbd_trials (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    trial_code TEXT NOT NULL UNIQUE,
    community_id INTEGER NOT NULL REFERENCES as27_communities(id),
    plot_id INTEGER NOT NULL REFERENCES as27_durian_plots(id),
    start_date TEXT NOT NULL,
    end_date TEXT NOT NULL,
    duration_weeks INTEGER NOT NULL DEFAULT 16,
    lead_researcher_id INTEGER NOT NULL REFERENCES as27_users(id),
    status TEXT NOT NULL DEFAULT 'planned',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS as27_rcbd_plot_units (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    trial_id INTEGER NOT NULL REFERENCES as27_rcbd_trials(id) ON DELETE CASCADE,
    block_rep INTEGER NOT NULL,
    treatment_code TEXT NOT NULL,
    tree_tag TEXT NOT NULL,
    gps_lat REAL NULL,
    gps_lng REAL NULL,
    UNIQUE(trial_id, block_rep, treatment_code)
);

CREATE TABLE IF NOT EXISTS as27_rcbd_measurements (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    unit_id INTEGER NOT NULL REFERENCES as27_rcbd_plot_units(id) ON DELETE CASCADE,
    week_no INTEGER NOT NULL,
    measured_date TEXT NOT NULL,
    soil_avail_n REAL NULL,
    soil_ext_p REAL NULL,
    soil_exch_k REAL NULL,
    soil_om_pct REAL NULL,
    soil_ph REAL NULL,
    leaf_n_pct REAL NULL,
    rhizosphere_cfu_log10 REAL NULL,
    leaf_flush_score INTEGER NULL,
    spad_value REAL NULL,
    n_deficiency_symptom INTEGER NOT NULL DEFAULT 0,
    chem_fert_cost_per_rai REAL NULL,
    lab_sample_code TEXT NULL,
    photo_path TEXT NULL,
    recorded_by INTEGER NOT NULL REFERENCES as27_users(id),
    client_uuid TEXT NULL UNIQUE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(unit_id, week_no)
);

CREATE TABLE IF NOT EXISTS as27_rcbd_anova_results (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    trial_id INTEGER NOT NULL REFERENCES as27_rcbd_trials(id) ON DELETE CASCADE,
    variable_name TEXT NOT NULL,
    week_no INTEGER NOT NULL,
    f_statistic REAL NOT NULL,
    p_value REAL NOT NULL,
    cv_pct REAL NULL,
    dmrt_groups_json TEXT NOT NULL,
    t2_or_t3_beats_t1 INTEGER NOT NULL DEFAULT 0,
    computed_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS as27_training_cohorts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    activity_id INTEGER NULL REFERENCES as27_activities(id) ON DELETE SET NULL,
    cohort_code TEXT NOT NULL UNIQUE,
    community_id INTEGER NOT NULL REFERENCES as27_communities(id),
    title_th TEXT NOT NULL,
    training_date TEXT NOT NULL,
    venue TEXT NOT NULL,
    target_participants INTEGER NOT NULL DEFAULT 30,
    manuals_allocated INTEGER NOT NULL DEFAULT 50,
    starter_kits_allocated INTEGER NOT NULL DEFAULT 30,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS as27_training_enrollments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    cohort_id INTEGER NOT NULL REFERENCES as27_training_cohorts(id) ON DELETE CASCADE,
    farmer_id INTEGER NOT NULL REFERENCES as27_users(id),
    registration_id INTEGER NULL REFERENCES as27_activity_registrations(id) ON DELETE SET NULL,
    attended INTEGER NOT NULL DEFAULT 0,
    starter_kit_received INTEGER NOT NULL DEFAULT 0,
    manual_received INTEGER NOT NULL DEFAULT 0,
    certificate_code TEXT NULL UNIQUE,
    enrolled_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(cohort_id, farmer_id)
);

CREATE TABLE IF NOT EXISTS as27_pre_post_assessments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    enrollment_id INTEGER NOT NULL REFERENCES as27_training_enrollments(id) ON DELETE CASCADE,
    assessment_type TEXT NOT NULL,
    score_raw REAL NOT NULL,
    max_score REAL NOT NULL DEFAULT 20.0,
    score_pct REAL NOT NULL,
    bcg_passed INTEGER NOT NULL DEFAULT 0,
    answers_json TEXT NULL,
    submitted_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(enrollment_id, assessment_type)
);

CREATE TABLE IF NOT EXISTS as27_social_engineer_records (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    student_id INTEGER NOT NULL REFERENCES as27_users(id),
    community_id INTEGER NOT NULL REFERENCES as27_communities(id),
    course_code TEXT NOT NULL DEFAULT '4103701',
    tool_type TEXT NOT NULL,
    title TEXT NOT NULL,
    payload_json TEXT NOT NULL,
    gps_lat REAL NULL,
    gps_lng REAL NULL,
    photo_paths_json TEXT NULL,
    advisor_verified INTEGER NOT NULL DEFAULT 0,
    verified_by INTEGER NULL REFERENCES as27_users(id),
    client_uuid TEXT NULL UNIQUE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS as27_gvh_surveys (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    farmer_id INTEGER NOT NULL REFERENCES as27_users(id),
    community_id INTEGER NOT NULL REFERENCES as27_communities(id),
    phase TEXT NOT NULL,
    domain_scores_json TEXT NOT NULL,
    total_gvh_score REAL NOT NULL,
    interviewer_id INTEGER NOT NULL REFERENCES as27_users(id),
    surveyed_at TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(farmer_id, phase)
);

CREATE TABLE IF NOT EXISTS as27_sroi_records (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    eval_code TEXT NOT NULL UNIQUE,
    total_investment_thb REAL NOT NULL,
    chem_cost_savings_thb REAL NOT NULL,
    starter_culture_value_thb REAL NOT NULL,
    deadweight_pct REAL NOT NULL DEFAULT 0.0,
    attribution_pct REAL NOT NULL DEFAULT 0.0,
    displacement_pct REAL NOT NULL DEFAULT 0.0,
    drop_off_pct REAL NOT NULL DEFAULT 0.0,
    discount_rate_pct REAL NOT NULL DEFAULT 3.5,
    net_social_value_thb REAL NOT NULL,
    sroi_ratio REAL NOT NULL,
    audit_evidence_json TEXT NOT NULL,
    evidence_hash TEXT NULL,
    computed_by INTEGER NOT NULL REFERENCES as27_users(id),
    computed_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS as27_budget_tracking (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    line_code TEXT NOT NULL UNIQUE,
    activity_no INTEGER NOT NULL,
    quarter TEXT NOT NULL,
    item_name TEXT NOT NULL,
    unit_qty REAL NOT NULL DEFAULT 1.0,
    unit_price REAL NOT NULL DEFAULT 0.0,
    unit_label TEXT NULL,
    planned_amount REAL NOT NULL,
    disbursed_amount REAL NOT NULL DEFAULT 0.0,
    disburse_date TEXT NULL,
    voucher_ref TEXT NULL,
    status TEXT NOT NULL DEFAULT 'planned',
    is_active INTEGER NOT NULL DEFAULT 1,
    deleted_at DATETIME NULL,
    updated_by INTEGER NULL REFERENCES as27_users(id),
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS as27_audit_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    actor_id INTEGER NULL,
    action TEXT NOT NULL,
    target_table TEXT NOT NULL,
    target_id TEXT NULL,
    ip_address TEXT NULL,
    meta_json TEXT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);
