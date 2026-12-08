-- AcadServ2027 Normalized 3NF Schema (34 Tables) - MySQL 8.0 / MariaDB 10.4+
-- Character Set: utf8mb4_unicode_ci | Engine: InnoDB | Soft-Delete Ready

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS as27_project_settings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(80) NOT NULL UNIQUE,
    setting_group ENUM('project_meta','kpi_targets','pr_branding','system_rules') NOT NULL DEFAULT 'project_meta',
    value_text TEXT NULL,
    value_json LONGTEXT NULL,
    description_th VARCHAR(255) NULL,
    updated_by INT UNSIGNED NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS as27_communities (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(30) NOT NULL UNIQUE,
    name_th VARCHAR(150) NOT NULL,
    moo VARCHAR(20) NOT NULL DEFAULT '',
    subdistrict VARCHAR(100) NOT NULL DEFAULT '',
    district VARCHAR(100) NOT NULL DEFAULT '',
    province VARCHAR(100) NOT NULL DEFAULT '',
    mou_partner_name VARCHAR(150) NOT NULL DEFAULT '',
    mou_signed_date DATE NULL,
    target_farmers INT UNSIGNED NOT NULL DEFAULT 30,
    center_lat DECIMAL(10,7) NULL,
    center_lng DECIMAL(10,7) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    deleted_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_comm_active (is_active, deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS as27_community_enterprises (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    community_id INT UNSIGNED NOT NULL,
    name_th VARCHAR(200) NOT NULL,
    registration_no VARCHAR(50) NULL,
    target_households INT UNSIGNED NOT NULL DEFAULT 15,
    target_bionplus_batches INT UNSIGNED NOT NULL DEFAULT 3,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    deleted_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT as27_fk_ce_community FOREIGN KEY (community_id) REFERENCES as27_communities(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS as27_target_groups (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    group_code VARCHAR(40) NOT NULL UNIQUE,
    name_th VARCHAR(180) NOT NULL,
    group_type ENUM('farmer','community_enterprise','social_engineer','integrated_course','mou_partner','other') NOT NULL DEFAULT 'farmer',
    community_id INT UNSIGNED NULL,
    enterprise_id INT UNSIGNED NULL,
    course_code VARCHAR(20) NULL,
    target_count INT UNSIGNED NOT NULL DEFAULT 0,
    dedup_parent_group_id INT UNSIGNED NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    deleted_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_tg_type_active (group_type, is_active, deleted_at),
    CONSTRAINT as27_fk_tg_comm FOREIGN KEY (community_id) REFERENCES as27_communities(id),
    CONSTRAINT as27_fk_tg_ce FOREIGN KEY (enterprise_id) REFERENCES as27_community_enterprises(id),
    CONSTRAINT as27_fk_tg_parent FOREIGN KEY (dedup_parent_group_id) REFERENCES as27_target_groups(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS as27_users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(60) NOT NULL UNIQUE,
    full_name VARCHAR(150) NOT NULL,
    role ENUM('pi_admin','researcher','social_engineer','enterprise_lead','farmer','executive_mou') NOT NULL DEFAULT 'farmer',
    phone VARCHAR(20) NULL,
    email VARCHAR(120) NULL UNIQUE,
    password_hash VARCHAR(255) NULL,
    pin_hash VARCHAR(255) NULL,
    community_id INT UNSIGNED NULL,
    enterprise_id INT UNSIGNED NULL,
    target_group_id INT UNSIGNED NULL,
    is_enterprise_member TINYINT(1) NOT NULL DEFAULT 0,
    student_id VARCHAR(20) NULL,
    student_major VARCHAR(100) NULL,
    pdpa_consent_accepted TINYINT(1) NOT NULL DEFAULT 0,
    pdpa_consent_at DATETIME NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    deleted_at DATETIME NULL,
    last_login_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_users_role_comm (role, community_id, is_active),
    INDEX idx_users_enterprise (enterprise_id, is_enterprise_member),
    CONSTRAINT as27_fk_users_community FOREIGN KEY (community_id) REFERENCES as27_communities(id),
    CONSTRAINT as27_fk_users_enterprise FOREIGN KEY (enterprise_id) REFERENCES as27_community_enterprises(id),
    CONSTRAINT as27_fk_users_tgroup FOREIGN KEY (target_group_id) REFERENCES as27_target_groups(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS as27_user_sessions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    device_info VARCHAR(255) NULL,
    ip_address VARCHAR(45) NULL,
    expires_at DATETIME NOT NULL,
    revoked_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_sessions_user_exp (user_id, expires_at),
    CONSTRAINT as27_fk_sessions_user FOREIGN KEY (user_id) REFERENCES as27_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS as27_team_profiles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(40) NOT NULL UNIQUE,
    user_id INT UNSIGNED NULL UNIQUE,
    name_th VARCHAR(150) NOT NULL,
    name_en VARCHAR(150) NULL,
    project_role VARCHAR(180) NOT NULL,
    leqs_sphere VARCHAR(60) NOT NULL,
    department VARCHAR(150) NOT NULL,
    faculty VARCHAR(150) NOT NULL DEFAULT 'คณะวิทยาศาสตร์และเทคโนโลยี มหาวิทยาลัยราชภัฏรำไพพรรณี',
    accent_color CHAR(7) NOT NULL DEFAULT '#10b981',
    photo_path VARCHAR(255) NOT NULL,
    bio TEXT NULL,
    research_areas_json LONGTEXT NULL,
    display_order TINYINT UNSIGNED NOT NULL DEFAULT 1,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    deleted_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_team_order_active (display_order, is_active, deleted_at),
    CONSTRAINT as27_fk_team_user FOREIGN KEY (user_id) REFERENCES as27_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS as27_activities (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    activity_code VARCHAR(30) NOT NULL UNIQUE,
    activity_no TINYINT UNSIGNED NOT NULL DEFAULT 1,
    title_th VARCHAR(220) NOT NULL,
    description_th TEXT NULL,
    community_id INT UNSIGNED NULL,
    start_datetime DATETIME NOT NULL,
    end_datetime DATETIME NOT NULL,
    venue VARCHAR(200) NULL,
    capacity INT UNSIGNED NOT NULL DEFAULT 30,
    waitlist_enabled TINYINT(1) NOT NULL DEFAULT 1,
    registration_open_at DATETIME NULL,
    registration_close_at DATETIME NULL,
    custom_form_schema_json LONGTEXT NULL,
    qr_checkin_token CHAR(32) NOT NULL UNIQUE,
    is_public TINYINT(1) NOT NULL DEFAULT 1,
    status ENUM('draft','open','ongoing','completed','cancelled') NOT NULL DEFAULT 'open',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    deleted_at DATETIME NULL,
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_act_status_public (status, is_public, is_active),
    CONSTRAINT as27_fk_act_comm FOREIGN KEY (community_id) REFERENCES as27_communities(id),
    CONSTRAINT as27_fk_act_creator FOREIGN KEY (created_by) REFERENCES as27_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS as27_pr_announcements (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(140) NOT NULL UNIQUE,
    activity_id INT UNSIGNED NULL,
    title_th VARCHAR(220) NOT NULL,
    summary_th VARCHAR(500) NULL,
    body_html MEDIUMTEXT NOT NULL,
    category ENUM('news','event','press_release','manual_update','results') NOT NULL DEFAULT 'news',
    cover_image_path VARCHAR(255) NULL,
    qr_share_token CHAR(32) NOT NULL UNIQUE,
    publish_status ENUM('draft','published','archived') NOT NULL DEFAULT 'published',
    published_at DATETIME NULL,
    is_pinned TINYINT(1) NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    deleted_at DATETIME NULL,
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_pr_status_pub (publish_status, published_at, is_active),
    CONSTRAINT as27_fk_pr_activity FOREIGN KEY (activity_id) REFERENCES as27_activities(id) ON DELETE SET NULL,
    CONSTRAINT as27_fk_pr_creator FOREIGN KEY (created_by) REFERENCES as27_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS as27_media_gallery (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    announcement_id INT UNSIGNED NULL,
    activity_id INT UNSIGNED NULL,
    field_event_id INT UNSIGNED NULL,
    media_type ENUM('banner','poster','photo','video_link','document') NOT NULL DEFAULT 'photo',
    file_path VARCHAR(255) NOT NULL,
    caption_th VARCHAR(255) NULL,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    is_public TINYINT(1) NOT NULL DEFAULT 1,
    uploaded_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_media_ann_act (announcement_id, activity_id),
    CONSTRAINT as27_fk_media_ann FOREIGN KEY (announcement_id) REFERENCES as27_pr_announcements(id) ON DELETE CASCADE,
    CONSTRAINT as27_fk_media_act FOREIGN KEY (activity_id) REFERENCES as27_activities(id) ON DELETE CASCADE,
    CONSTRAINT as27_fk_media_uploader FOREIGN KEY (uploaded_by) REFERENCES as27_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS as27_activity_registrations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    activity_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NULL,
    applicant_name VARCHAR(150) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    community_id INT UNSIGNED NULL,
    target_group_id INT UNSIGNED NULL,
    is_enterprise_member TINYINT(1) NOT NULL DEFAULT 0,
    dedup_key VARCHAR(80) NOT NULL,
    status ENUM('pending','approved','waitlisted','rejected','cancelled') NOT NULL DEFAULT 'approved',
    qr_ticket_token CHAR(32) NOT NULL UNIQUE,
    answers_json LONGTEXT NULL,
    notes TEXT NULL,
    pdpa_consent_accepted TINYINT(1) NOT NULL DEFAULT 1,
    approved_by INT UNSIGNED NULL,
    approved_at DATETIME NULL,
    checked_in_at DATETIME NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    deleted_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_act_dedup (activity_id, dedup_key),
    INDEX idx_reg_status (activity_id, status),
    CONSTRAINT as27_fk_reg_act FOREIGN KEY (activity_id) REFERENCES as27_activities(id) ON DELETE CASCADE,
    CONSTRAINT as27_fk_reg_user FOREIGN KEY (user_id) REFERENCES as27_users(id) ON DELETE SET NULL,
    CONSTRAINT as27_fk_reg_comm FOREIGN KEY (community_id) REFERENCES as27_communities(id),
    CONSTRAINT as27_fk_reg_tg FOREIGN KEY (target_group_id) REFERENCES as27_target_groups(id) ON DELETE SET NULL,
    CONSTRAINT as27_fk_reg_approver FOREIGN KEY (approved_by) REFERENCES as27_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS as27_field_events (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    activity_id INT UNSIGNED NULL,
    community_id INT UNSIGNED NOT NULL,
    title_th VARCHAR(200) NOT NULL,
    event_date DATE NOT NULL,
    venue VARCHAR(200) NULL,
    gps_lat DECIMAL(10,7) NULL,
    gps_lng DECIMAL(10,7) NULL,
    geofence_radius_m INT UNSIGNED NOT NULL DEFAULT 500,
    qr_checkin_token CHAR(32) NOT NULL UNIQUE,
    lead_user_id INT UNSIGNED NULL,
    status ENUM('scheduled','ongoing','completed','cancelled') NOT NULL DEFAULT 'scheduled',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    deleted_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_fe_comm_date (community_id, event_date),
    CONSTRAINT as27_fk_fe_act FOREIGN KEY (activity_id) REFERENCES as27_activities(id) ON DELETE SET NULL,
    CONSTRAINT as27_fk_fe_comm FOREIGN KEY (community_id) REFERENCES as27_communities(id),
    CONSTRAINT as27_fk_fe_lead FOREIGN KEY (lead_user_id) REFERENCES as27_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS as27_field_checkins (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    field_event_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NULL,
    registration_id INT UNSIGNED NULL,
    checkin_method ENUM('qr_scan','gps_self','staff_manual') NOT NULL DEFAULT 'qr_scan',
    gps_lat DECIMAL(10,7) NULL,
    gps_lng DECIMAL(10,7) NULL,
    photo_path VARCHAR(255) NULL,
    checked_in_by INT UNSIGNED NULL,
    checked_in_at DATETIME NOT NULL,
    client_uuid CHAR(36) NULL UNIQUE,
    INDEX idx_fchk_event (field_event_id, checked_in_at),
    CONSTRAINT as27_fk_fchk_event FOREIGN KEY (field_event_id) REFERENCES as27_field_events(id) ON DELETE CASCADE,
    CONSTRAINT as27_fk_fchk_user FOREIGN KEY (user_id) REFERENCES as27_users(id) ON DELETE SET NULL,
    CONSTRAINT as27_fk_fchk_reg FOREIGN KEY (registration_id) REFERENCES as27_activity_registrations(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS as27_dynamic_form_templates (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    form_code VARCHAR(40) NOT NULL UNIQUE,
    title_th VARCHAR(200) NOT NULL,
    module_type ENUM('soil_leaf','rcbd','social_engineer','pre_post','gvh','fertilizer_log','custom') NOT NULL DEFAULT 'custom',
    schema_json LONGTEXT NOT NULL,
    version INT UNSIGNED NOT NULL DEFAULT 1,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    deleted_at DATETIME NULL,
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT as27_fk_dft_creator FOREIGN KEY (created_by) REFERENCES as27_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS as27_dynamic_form_submissions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    template_id INT UNSIGNED NOT NULL,
    field_event_id INT UNSIGNED NULL,
    community_id INT UNSIGNED NULL,
    target_group_id INT UNSIGNED NULL,
    submitted_by INT UNSIGNED NOT NULL,
    payload_json LONGTEXT NOT NULL,
    gps_lat DECIMAL(10,7) NULL,
    gps_lng DECIMAL(10,7) NULL,
    photo_paths_json LONGTEXT NULL,
    client_uuid CHAR(36) NULL UNIQUE,
    submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_dfs_tpl_comm (template_id, community_id),
    CONSTRAINT as27_fk_dfs_tpl FOREIGN KEY (template_id) REFERENCES as27_dynamic_form_templates(id),
    CONSTRAINT as27_fk_dfs_fe FOREIGN KEY (field_event_id) REFERENCES as27_field_events(id) ON DELETE SET NULL,
    CONSTRAINT as27_fk_dfs_comm FOREIGN KEY (community_id) REFERENCES as27_communities(id),
    CONSTRAINT as27_fk_dfs_tg FOREIGN KEY (target_group_id) REFERENCES as27_target_groups(id) ON DELETE SET NULL,
    CONSTRAINT as27_fk_dfs_user FOREIGN KEY (submitted_by) REFERENCES as27_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS as27_durian_plots (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    plot_code VARCHAR(30) NOT NULL UNIQUE,
    farmer_id INT UNSIGNED NOT NULL,
    community_id INT UNSIGNED NOT NULL,
    plot_name VARCHAR(120) NOT NULL,
    area_rai DECIMAL(8,2) NOT NULL DEFAULT 1.00,
    tree_count INT UNSIGNED NOT NULL DEFAULT 20,
    avg_tree_age_years DECIMAL(4,1) NOT NULL DEFAULT 7.0,
    cultivar VARCHAR(60) NOT NULL DEFAULT 'หมอนทอง',
    phenological_stage ENUM('S1_RECOVERY','S2_LEAF_FLUSH','S3_PRE_FLOWER','S4_FLOWER_SET','S5_FRUIT_DEV','S6_MATURITY') NOT NULL DEFAULT 'S1_RECOVERY',
    baseline_chem_n_kg_per_rai DECIMAL(8,2) NULL,
    baseline_chem_cost_per_rai DECIMAL(10,2) NULL,
    gps_lat DECIMAL(10,7) NULL,
    gps_lng DECIMAL(10,7) NULL,
    client_uuid CHAR(36) NULL UNIQUE,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    deleted_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_plots_farmer (farmer_id),
    INDEX idx_plots_comm (community_id),
    CONSTRAINT as27_fk_plots_farmer FOREIGN KEY (farmer_id) REFERENCES as27_users(id),
    CONSTRAINT as27_fk_plots_comm FOREIGN KEY (community_id) REFERENCES as27_communities(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS as27_soil_leaf_analyses (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    plot_id INT UNSIGNED NOT NULL,
    sample_code VARCHAR(40) NULL UNIQUE,
    source_type ENUM('field_soil_kit','lab_analysis') NOT NULL DEFAULT 'field_soil_kit',
    sampled_date DATE NOT NULL,
    soil_n_mg_kg DECIMAL(8,2) NULL,
    soil_p_mg_kg DECIMAL(8,2) NULL,
    soil_k_mg_kg DECIMAL(8,2) NULL,
    soil_om_pct DECIMAL(5,2) NULL,
    soil_ph DECIMAL(4,2) NULL,
    leaf_n_pct DECIMAL(5,2) NULL,
    rhizosphere_cfu_log10 DECIMAL(5,2) NULL,
    recorded_by INT UNSIGNED NOT NULL,
    client_uuid CHAR(36) NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_soil_plot_date (plot_id, sampled_date),
    CONSTRAINT as27_fk_soil_plot FOREIGN KEY (plot_id) REFERENCES as27_durian_plots(id) ON DELETE CASCADE,
    CONSTRAINT as27_fk_soil_recorder FOREIGN KEY (recorded_by) REFERENCES as27_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS as27_ai_recommendations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    plot_id INT UNSIGNED NULL,
    analysis_id INT UNSIGNED NULL,
    model_version VARCHAR(30) NOT NULL DEFAULT 'hybrid-v1.0',
    phenological_stage VARCHAR(40) NOT NULL,
    rec_n_kg_per_tree DECIMAL(6,3) NOT NULL,
    rec_p2o5_kg_per_tree DECIMAL(6,3) NOT NULL,
    rec_k2o_kg_per_tree DECIMAL(6,3) NOT NULL,
    rec_formula_text VARCHAR(255) NOT NULL,
    bionplus_dosage_ml_per_tree DECIMAL(8,2) NOT NULL,
    n_reduction_pct DECIMAL(5,2) NOT NULL,
    est_cost_saving_pct DECIMAL(5,2) NOT NULL,
    est_cost_saving_thb_per_rai DECIMAL(10,2) NOT NULL,
    ph_om_advisory TEXT NULL,
    guardrail_flags LONGTEXT NULL,
    confidence_score DECIMAL(4,3) NOT NULL DEFAULT 0.900,
    input_snapshot_json LONGTEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_airec_plot_created (plot_id, created_at),
    CONSTRAINT as27_fk_airec_plot FOREIGN KEY (plot_id) REFERENCES as27_durian_plots(id) ON DELETE SET NULL,
    CONSTRAINT as27_fk_airec_analysis FOREIGN KEY (analysis_id) REFERENCES as27_soil_leaf_analyses(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS as27_fertilizer_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    plot_id INT UNSIGNED NOT NULL,
    recommendation_id INT UNSIGNED NULL,
    log_type ENUM('purchase','application') NOT NULL DEFAULT 'purchase',
    action_date DATE NOT NULL,
    fertilizer_name VARCHAR(120) NOT NULL,
    is_biofertilizer TINYINT(1) NOT NULL DEFAULT 0,
    quantity_kg_or_l DECIMAL(8,2) NOT NULL,
    n_element_kg DECIMAL(8,3) NULL,
    total_cost_thb DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    receipt_photo_path VARCHAR(255) NULL,
    verified_by INT UNSIGNED NULL,
    verified_at DATETIME NULL,
    recorded_by INT UNSIGNED NOT NULL,
    client_uuid CHAR(36) NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_flog_plot_date (plot_id, action_date),
    INDEX idx_flog_verify (verified_by, log_type),
    CONSTRAINT as27_fk_flog_plot FOREIGN KEY (plot_id) REFERENCES as27_durian_plots(id) ON DELETE CASCADE,
    CONSTRAINT as27_fk_flog_rec FOREIGN KEY (recommendation_id) REFERENCES as27_ai_recommendations(id) ON DELETE SET NULL,
    CONSTRAINT as27_fk_flog_recorder FOREIGN KEY (recorded_by) REFERENCES as27_users(id),
    CONSTRAINT as27_fk_flog_verifier FOREIGN KEY (verified_by) REFERENCES as27_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS as27_bionplus_batches (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    batch_code VARCHAR(40) NOT NULL UNIQUE,
    qr_token CHAR(32) NOT NULL UNIQUE,
    producer_type ENUM('lab_rbru','community_enterprise') NOT NULL,
    enterprise_id INT UNSIGNED NULL,
    strain_formula ENUM('consortium_pnd23_snd33','pnd23_only') NOT NULL DEFAULT 'consortium_pnd23_snd33',
    medium_type VARCHAR(100) NOT NULL DEFAULT 'Modified Molasses Medium',
    sets_produced INT UNSIGNED NOT NULL DEFAULT 0,
    volume_liters DECIMAL(8,2) NOT NULL DEFAULT 0.00,
    production_date DATE NOT NULL,
    expiry_date DATE NOT NULL,
    qc_status ENUM('pending','passed','failed','quarantined') NOT NULL DEFAULT 'pending',
    produced_by INT UNSIGNED NOT NULL,
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_batch_type_status (producer_type, qc_status),
    CONSTRAINT as27_fk_batch_enterprise FOREIGN KEY (enterprise_id) REFERENCES as27_community_enterprises(id),
    CONSTRAINT as27_fk_batch_producer FOREIGN KEY (produced_by) REFERENCES as27_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS as27_bionplus_qc_tests (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    batch_id INT UNSIGNED NOT NULL,
    test_code VARCHAR(40) NOT NULL UNIQUE,
    test_date DATE NOT NULL,
    viable_cfu_per_ml DECIMAL(14,2) NOT NULL,
    ammonium_mg_l DECIMAL(8,2) NOT NULL,
    contamination_free TINYINT(1) NOT NULL DEFAULT 1,
    biosafety_verified TINYINT(1) NOT NULL DEFAULT 1,
    shelf_life_days INT UNSIGNED NULL,
    ph_value DECIMAL(4,2) NULL,
    overall_pass TINYINT(1) NOT NULL,
    tester_id INT UNSIGNED NOT NULL,
    lab_report_path VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_qc_batch_pass (batch_id, overall_pass),
    CONSTRAINT as27_fk_qc_batch FOREIGN KEY (batch_id) REFERENCES as27_bionplus_batches(id) ON DELETE CASCADE,
    CONSTRAINT as27_fk_qc_tester FOREIGN KEY (tester_id) REFERENCES as27_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS as27_bionplus_distributions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    batch_id INT UNSIGNED NOT NULL,
    recipient_user_id INT UNSIGNED NOT NULL,
    purpose ENUM('rcbd_trial','farmer_training_kit','community_propagation','plot_application') NOT NULL,
    sets_issued INT UNSIGNED NOT NULL,
    issued_date DATE NOT NULL,
    issued_by INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_dist_batch (batch_id),
    INDEX idx_dist_recipient (recipient_user_id),
    CONSTRAINT as27_fk_dist_batch FOREIGN KEY (batch_id) REFERENCES as27_bionplus_batches(id),
    CONSTRAINT as27_fk_dist_recipient FOREIGN KEY (recipient_user_id) REFERENCES as27_users(id),
    CONSTRAINT as27_fk_dist_issuer FOREIGN KEY (issued_by) REFERENCES as27_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS as27_rcbd_trials (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    trial_code VARCHAR(30) NOT NULL UNIQUE,
    community_id INT UNSIGNED NOT NULL,
    plot_id INT UNSIGNED NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    duration_weeks TINYINT UNSIGNED NOT NULL DEFAULT 16,
    lead_researcher_id INT UNSIGNED NOT NULL,
    status ENUM('planned','active','completed') NOT NULL DEFAULT 'planned',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT as27_fk_rcbd_comm FOREIGN KEY (community_id) REFERENCES as27_communities(id),
    CONSTRAINT as27_fk_rcbd_plot FOREIGN KEY (plot_id) REFERENCES as27_durian_plots(id),
    CONSTRAINT as27_fk_rcbd_lead FOREIGN KEY (lead_researcher_id) REFERENCES as27_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS as27_rcbd_plot_units (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    trial_id INT UNSIGNED NOT NULL,
    block_rep TINYINT UNSIGNED NOT NULL,
    treatment_code ENUM('T1','T2','T3','T4') NOT NULL,
    tree_tag VARCHAR(30) NOT NULL,
    gps_lat DECIMAL(10,7) NULL,
    gps_lng DECIMAL(10,7) NULL,
    UNIQUE KEY uq_rcbd_unit (trial_id, block_rep, treatment_code),
    CONSTRAINT as27_fk_unit_trial FOREIGN KEY (trial_id) REFERENCES as27_rcbd_trials(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS as27_rcbd_measurements (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    unit_id INT UNSIGNED NOT NULL,
    week_no TINYINT UNSIGNED NOT NULL,
    measured_date DATE NOT NULL,
    soil_avail_n DECIMAL(8,2) NULL,
    soil_ext_p DECIMAL(8,2) NULL,
    soil_exch_k DECIMAL(8,2) NULL,
    soil_om_pct DECIMAL(5,2) NULL,
    soil_ph DECIMAL(4,2) NULL,
    leaf_n_pct DECIMAL(5,2) NULL,
    rhizosphere_cfu_log10 DECIMAL(5,2) NULL,
    leaf_flush_score TINYINT UNSIGNED NULL,
    spad_value DECIMAL(5,2) NULL,
    n_deficiency_symptom TINYINT(1) NOT NULL DEFAULT 0,
    chem_fert_cost_per_rai DECIMAL(10,2) NULL,
    lab_sample_code VARCHAR(40) NULL,
    photo_path VARCHAR(255) NULL,
    recorded_by INT UNSIGNED NOT NULL,
    client_uuid CHAR(36) NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_unit_week (unit_id, week_no),
    CONSTRAINT as27_fk_meas_unit FOREIGN KEY (unit_id) REFERENCES as27_rcbd_plot_units(id) ON DELETE CASCADE,
    CONSTRAINT as27_fk_meas_recorder FOREIGN KEY (recorded_by) REFERENCES as27_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS as27_rcbd_anova_results (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    trial_id INT UNSIGNED NOT NULL,
    variable_name VARCHAR(60) NOT NULL,
    week_no TINYINT UNSIGNED NOT NULL,
    f_statistic DECIMAL(10,4) NOT NULL,
    p_value DECIMAL(10,6) NOT NULL,
    cv_pct DECIMAL(6,2) NULL,
    dmrt_groups_json LONGTEXT NOT NULL,
    t2_or_t3_beats_t1 TINYINT(1) NOT NULL DEFAULT 0,
    computed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_anova_trial_var (trial_id, variable_name, week_no),
    CONSTRAINT as27_fk_anova_trial FOREIGN KEY (trial_id) REFERENCES as27_rcbd_trials(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS as27_training_cohorts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    activity_id INT UNSIGNED NULL,
    cohort_code VARCHAR(30) NOT NULL UNIQUE,
    community_id INT UNSIGNED NOT NULL,
    title_th VARCHAR(200) NOT NULL,
    training_date DATE NOT NULL,
    venue VARCHAR(200) NOT NULL,
    target_participants INT UNSIGNED NOT NULL DEFAULT 30,
    manuals_allocated INT UNSIGNED NOT NULL DEFAULT 50,
    starter_kits_allocated INT UNSIGNED NOT NULL DEFAULT 30,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT as27_fk_trn_act FOREIGN KEY (activity_id) REFERENCES as27_activities(id) ON DELETE SET NULL,
    CONSTRAINT as27_fk_trn_comm FOREIGN KEY (community_id) REFERENCES as27_communities(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS as27_training_enrollments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cohort_id INT UNSIGNED NOT NULL,
    farmer_id INT UNSIGNED NOT NULL,
    registration_id INT UNSIGNED NULL,
    attended TINYINT(1) NOT NULL DEFAULT 0,
    starter_kit_received TINYINT(1) NOT NULL DEFAULT 0,
    manual_received TINYINT(1) NOT NULL DEFAULT 0,
    certificate_code VARCHAR(40) NULL UNIQUE,
    enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_cohort_farmer (cohort_id, farmer_id),
    CONSTRAINT as27_fk_enr_cohort FOREIGN KEY (cohort_id) REFERENCES as27_training_cohorts(id) ON DELETE CASCADE,
    CONSTRAINT as27_fk_enr_farmer FOREIGN KEY (farmer_id) REFERENCES as27_users(id),
    CONSTRAINT as27_fk_enr_reg FOREIGN KEY (registration_id) REFERENCES as27_activity_registrations(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS as27_pre_post_assessments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    enrollment_id INT UNSIGNED NOT NULL,
    assessment_type ENUM('pre','post') NOT NULL,
    score_raw DECIMAL(5,2) NOT NULL,
    max_score DECIMAL(5,2) NOT NULL DEFAULT 20.00,
    score_pct DECIMAL(5,2) NOT NULL,
    bcg_passed TINYINT(1) NOT NULL DEFAULT 0,
    answers_json LONGTEXT NULL,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_enr_type (enrollment_id, assessment_type),
    CONSTRAINT as27_fk_assess_enr FOREIGN KEY (enrollment_id) REFERENCES as27_training_enrollments(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS as27_social_engineer_records (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL,
    community_id INT UNSIGNED NOT NULL,
    course_code VARCHAR(20) NOT NULL DEFAULT '4103701',
    tool_type VARCHAR(40) NOT NULL,
    title VARCHAR(200) NOT NULL,
    payload_json LONGTEXT NOT NULL,
    gps_lat DECIMAL(10,7) NULL,
    gps_lng DECIMAL(10,7) NULL,
    photo_paths_json LONGTEXT NULL,
    advisor_verified TINYINT(1) NOT NULL DEFAULT 0,
    verified_by INT UNSIGNED NULL,
    client_uuid CHAR(36) NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_se_course_tool (course_code, tool_type),
    CONSTRAINT as27_fk_se_student FOREIGN KEY (student_id) REFERENCES as27_users(id),
    CONSTRAINT as27_fk_se_comm FOREIGN KEY (community_id) REFERENCES as27_communities(id),
    CONSTRAINT as27_fk_se_advisor FOREIGN KEY (verified_by) REFERENCES as27_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS as27_gvh_surveys (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    farmer_id INT UNSIGNED NOT NULL,
    community_id INT UNSIGNED NOT NULL,
    phase ENUM('pre','post') NOT NULL,
    domain_scores_json LONGTEXT NOT NULL,
    total_gvh_score DECIMAL(6,2) NOT NULL,
    interviewer_id INT UNSIGNED NOT NULL,
    surveyed_at DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_gvh_farmer_phase (farmer_id, phase),
    INDEX idx_gvh_comm_phase (community_id, phase),
    CONSTRAINT as27_fk_gvh_farmer FOREIGN KEY (farmer_id) REFERENCES as27_users(id),
    CONSTRAINT as27_fk_gvh_comm FOREIGN KEY (community_id) REFERENCES as27_communities(id),
    CONSTRAINT as27_fk_gvh_interviewer FOREIGN KEY (interviewer_id) REFERENCES as27_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS as27_sroi_records (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    eval_code VARCHAR(30) NOT NULL UNIQUE,
    total_investment_thb DECIMAL(12,2) NOT NULL,
    chem_cost_savings_thb DECIMAL(12,2) NOT NULL,
    starter_culture_value_thb DECIMAL(12,2) NOT NULL,
    deadweight_pct DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    attribution_pct DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    displacement_pct DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    drop_off_pct DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    discount_rate_pct DECIMAL(5,2) NOT NULL DEFAULT 3.50,
    net_social_value_thb DECIMAL(12,2) NOT NULL,
    sroi_ratio DECIMAL(6,3) NOT NULL,
    audit_evidence_json LONGTEXT NOT NULL,
    evidence_hash CHAR(64) NULL,
    computed_by INT UNSIGNED NOT NULL,
    computed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT as27_fk_sroi_user FOREIGN KEY (computed_by) REFERENCES as27_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS as27_budget_tracking (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    line_code VARCHAR(25) NOT NULL UNIQUE,
    activity_no TINYINT UNSIGNED NOT NULL,
    quarter ENUM('Q1','Q2','Q3','Q4') NOT NULL,
    item_name VARCHAR(200) NOT NULL,
    unit_qty DECIMAL(8,2) NOT NULL DEFAULT 1.00,
    unit_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    unit_label VARCHAR(40) NULL,
    planned_amount DECIMAL(10,2) NOT NULL,
    disbursed_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    disburse_date DATE NULL,
    voucher_ref VARCHAR(60) NULL,
    status ENUM('planned','in_progress','disbursed') NOT NULL DEFAULT 'planned',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    deleted_at DATETIME NULL,
    updated_by INT UNSIGNED NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_budget_act_q_active (activity_no, quarter, is_active, deleted_at),
    CONSTRAINT as27_fk_budget_user FOREIGN KEY (updated_by) REFERENCES as27_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS as27_audit_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    actor_id INT UNSIGNED NULL,
    action VARCHAR(60) NOT NULL,
    target_table VARCHAR(60) NOT NULL,
    target_id VARCHAR(60) NULL,
    ip_address VARCHAR(45) NULL,
    meta_json LONGTEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_audit_actor_time (actor_id, created_at),
    INDEX idx_audit_target (target_table, target_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
