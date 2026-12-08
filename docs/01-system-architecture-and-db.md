# สถาปัตยกรรมระบบและฐานข้อมูล (System Architecture & Database Blueprint)
## ระบบสารสนเทศบริการวิชาการ มรภ.รำไพพรรณี ประจำปีงบประมาณ พ.ศ. 2570 (`AcadServ2027`)

> **ชื่อโครงการ:** โครงการส่งเสริมการลดการใช้ปุ๋ยเคมีในสวนทุเรียนด้วยปุ๋ยชีวภาพจากแบคทีเรียตรึงไนโตรเจนอิสระสายพันธุ์ท้องถิ่นร่วมกับระบบแนะนำการจัดการธาตุอาหารเฉพาะแปลงด้วยปัญญาประดิษฐ์ เพื่อยกระดับเศรษฐกิจชุมชนชาวสวนผลไม้  
> **ระยะเวลาดำเนินงาน:** 25 พฤศจิกายน 2569 – 6 สิงหาคม 2570 (เบิกจ่ายแล้วเสร็จภายใน 6 สิงหาคม 2570)  
> **งบประมาณรวม (ฐานปรับปรุงใหม่ — แก้ไขแบบไดนามิกได้ใน Admin CMS):** **280,000 บาท** (ไตรมาส 1: 65,000 | ไตรมาส 2: 90,000 | ไตรมาส 3: 97,000 | ไตรมาส 4: 28,000 บาท)  
> **พื้นที่เป้าหมายตั้งต้น (Dynamic Master Data — 2 ชุมชน MOU):** หมู่ 3 บ้านบ่อพลอย ต.บ่อพลอย อ.บ่อไร่ จ.ตราด (ทต.บ่อพลอย) และ หมู่ 1 บ้านช้างข้าม ต.ช้างข้าม อ.นายายอาม จ.จันทบุรี (ทต.ช้างข้าม)  
> **กลุ่มเป้าหมายตั้งต้น:** เกษตรกรชาวสวนทุเรียน 60 ราย (บ่อพลอย 30 ราย รวมสมาชิกกลุ่มวิสาหกิจชุมชนผู้ปลูกทุเรียนแปลงใหญ่คุณภาพส่งออก ต.บ่อพลอย 15 ครัวเรือนโดยไม่นับซ้ำ + ช้างข้าม 30 ราย), นักศึกษาวิศวกรสังคม 12 คน (บูรณาการ 3 รายวิชา: `4103701`, `4104601`, `4014973`)

---

## 1. สถาปัตยกรรมระบบ (System Architecture)

### 1.1 หลักการออกแบบเชิงวิศวกรรม (Architectural Principles)
1. **XAMPP-First & Zero-Friction Deployment:** พัฒนาแกนหลักด้วย **PHP 8.2+ (RESTful API & SSR Shell)** ร่วมกับ **MySQL 8.0 / MariaDB 10.6+** เพื่อให้พร้อมรันทันทีบน XAMPP สำหรับการพัฒนาและสาธิตในพื้นที่ และย้ายขึ้นเครื่องแม่ข่ายของมหาวิทยาลัยราชภัฏรำไพพรรณี (RBRU Production Server) ได้โดยไม่ต้องพึ่งพาโครงสร้างคลาวด์ที่มีค่าใช้จ่ายรายเดือน
2. **Full Dynamic Back-Office (Admin CMS) & Zero Hardcoding:** ห้ามฝังค่าคงที่ (Hardcode) สำหรับรายชื่อชุมชน กลุ่มเป้าหมาย รายการงบประมาณ กิจกรรม หรือค่าเป้าหมาย KPI ในโค้ด ทุกข้อมูลหลักบริหารจัดการผ่าน **Admin CMS (CRUD + Soft-Delete)** รองรับวงจรงานบริการวิชาการครบวงจร 5 ขั้นตอน:
   - (1) จัดการข้อมูลหลักและงบประมาณแบบไดนามิก (Dynamic Master Data & Budget CMS)
   - (2) ประชาสัมพันธ์กิจกรรม ข่าวสาร ปฏิทิน และแกลเลอรีภาพพร้อมลิงก์/QR แชร์สาธารณะ (Public PR & Content CMS)
   - (3) รับสมัครเข้าร่วมกิจกรรมออนไลน์ ระบบคิวสำรอง (Waitlist) ตัดซ้ำอัตโนมัติ และออก QR e-Ticket (Online Registration)
   - (4) ลงพื้นที่จัดกิจกรรม เช็คอินด้วย GPS/QR และเก็บข้อมูลภาคสนามผ่านฟอร์มไดนามิกแบบออฟไลน์ (Field Execution & Dynamic Survey)
   - (5) วิเคราะห์ข้อมูลสถิติ-ผลกระทบแบบกรองได้ตามชุมชน/กลุ่มเป้าหมายที่มีจริงในฐานข้อมูล และส่งออกรายงาน Excel/CSV/PDF (Dynamic Analytics & Export)
3. **Decoupled Scientific & AI Analytics Microservice:** แยกส่วนประมวลผลทางวิทยาศาสตร์ขั้นสูง (AI Nutrient Recommendation, RCBD ANOVA + DMRT, Paired t-test / Normalized Gain, GVH และ SROI ที่อ่านตัวหารงบประมาณแบบสดจาก `SUM(budget_tracking.planned_amount)`) ออกเป็น **Python 3.11+ Analytics Service** รองรับ 2 โหมด:
   - **HTTP Microservice Mode (FastAPI + Uvicorn):** รันภายในที่ `127.0.0.1:8001` ตอบสนองต่ำกว่า 150 ms
   - **CLI Fallback Mode (`proc_open` JSON Pipe):** สำหรับเครื่อง XAMPP ที่ไม่ต้องการรัน Daemon เพิ่มเติม
4. **Mobile-First PWA with Offline Resilience:** สวนทุเรียนใน อ.บ่อไร่ จ.ตราด และ อ.นายายอาม จ.จันทบุรี มีจุดอับสัญญาณอินเทอร์เน็ต ระบบหน้าบ้านจึงเป็น **Progressive Web App (PWA)** ใช้ **Service Worker** และ **IndexedDB** บันทึกค่าดิน ใบเสร็จปุ๋ย เช็คอินภาคสนาม เครื่องมือวิศวกรสังคม 4 ชนิด ฟอร์มไดนามิก และแปลง RCBD แบบออฟไลน์ แล้วซิงก์อัตโนมัติเมื่อมีสัญญาณ
5. **Scientific & Audit Integrity:** ไม่มีตัวชี้วัดผลผลิตหรือยอดขายทุเรียน (No Durian Yield/Sales KPI) ภายในกรอบเวลา 8.5 เดือน (พ.ย. 2569 – ส.ค. 2570) เนื่องจากทุเรียนเป็นไม้ยืนต้นที่ต้องใช้รอบการผลิตอย่างน้อย 1 ปีขึ้นไป ระบบโฟกัสที่ข้อมูลดิน-ใบ การลดไนโตรเจนเคมี ($\ge 25\%$) การลดต้นทุนปุ๋ยเคมีต่อไร่ ($\ge 20\%$) คุณภาพ RBRU Bio-NPlus และหลักฐานใบเสร็จ/บันทึกการซื้อเพื่อคำนวณ SROI ($\ge 1.5\times$) และ GVH ($\ge 15\%$) อย่างโปร่งใส

### 1.2 แผนภาพสถาปัตยกรรมระบบ (System Architecture Diagram)

```mermaid
flowchart TB
    subgraph ClientLayer["1. Client & Edge Layer (Public Web + Mobile-First PWA + Admin CMS)"]
        PublicPR["Public PR & Registration Portal\n(News, Calendar, Gallery, Online Reg, QR e-Ticket)"]
        PWA["Farmer & Field PWA\n(HTML5 / Tailwind / Alpine.js + GPS/QR Check-in)"]
        SW["Service Worker\n(Static Asset & Form Schema Cache)"]
        IDB["IndexedDB Offline Queue\n(Plots, Logs, RCBD, 4 SE Tools, Check-ins, Dynamic Forms)"]
        AdminCMS["Admin Back-Office CMS & Cockpits\n(Master Data CRUD, Budget 280k, Lab, RCBD, Executive MOU)"]
        PWA <--> SW
        PWA <--> IDB
    end

    subgraph EdgeSecurity["2. Web Server & Security Gateway"]
        Apache["Apache / Nginx (HTTPS TLS 1.3)\nCSP + CORS + Rate Limiter + PDPA Guard"]
    end

    subgraph AppLayer["3. Core Application Layer (XAMPP-Ready PHP 8.2+)"]
        Router["REST API Router (/api/v1/*)"]
        Auth["Auth & RBAC Engine\n(6-Digit PIN for Farmers + Password/JWT)"]
        CmsSvc["Dynamic CMS & Lifecycle Services\n(Master Data, PR, Registration/Waitlist, Field Check-in, Form Builder)"]
        SyncMgr["Offline Sync Manager\n(Idempotency-Key & Conflict Resolver)"]
        DomainSvc["Academic Service Modules\n(Bio-NPlus QR, Training LMS, SE Tools, Dynamic Budget)"]
        ExportGen["Report, QR & Export Engine\n(Excel/CSV/PDF + QR e-Ticket & Batch QR)"]
    end

    subgraph AnalyticsLayer["4. Scientific & AI Analytics Layer (Python 3.11+)"]
        PyGateway["FastAPI (127.0.0.1:8001)\nหรือ CLI JSON Fallback"]
        AIEngine["AI Site-Specific Nutrient Engine\n(Hybrid Rule + ML, >=25% N Reduction)"]
        StatEngine["Dynamic Statistics Engine\n(Multi-Community RCBD ANOVA/DMRT + Paired t-test)"]
        ImpactEngine["Dynamic Impact Engine\n(GVH >=15% & SROI >=1.5x using Live DB Budget)"]
        PyGateway --> AIEngine
        PyGateway --> StatEngine
        PyGateway --> ImpactEngine
    end

    subgraph DataLayer["5. Persistence & Storage Layer"]
        DB[("MySQL 8.0 / MariaDB 10.6+\n(Normalized 3NF, 34 Tables, Soft-Delete, InnoDB utf8mb4)")]
        FileStore["Local Protected File Storage\n(PR Banners, Gallery, Receipts, Leaf Photos, Lab PDFs)"]
        Backup["Automated Daily mysqldump\n& Encrypted Archive"]
    end

    PublicPR -->|"HTTPS JSON"| Apache
    PWA -->|"HTTPS JSON / Background Sync"| Apache
    AdminCMS -->|"HTTPS JSON"| Apache
    Apache --> Router
    Router --> Auth
    Router --> CmsSvc
    Router --> SyncMgr
    Router --> DomainSvc
    Router --> ExportGen
    DomainSvc <-->|"HTTP Internal / CLI JSON"| PyGateway
    Auth --> DB
    CmsSvc --> DB
    SyncMgr --> DB
    DomainSvc --> DB
    CmsSvc --> FileStore
    DomainSvc --> FileStore
    PyGateway -.->|"Read-Only / Computed Write via API"| DB
    DB --> Backup
```

### 1.3 กลไกการทำงานแบบออฟไลน์และการซิงก์ข้อมูล (Offline-First PWA Sync Protocol)
- **App Shell & Schema Pre-caching:** แคชหน้าหลัก หน้าป้อนค่าดิน ฟอร์มเช็คอินภาคสนาม ฟอร์มไดนามิก (`dynamic_form_templates.schema_json`) และเครื่องมือวิศวกรสังคม 4 ชนิด ผ่าน Service Worker
- **Idempotency & Conflict Resolution:** ทุกคำขอที่สร้างขณะออฟไลน์จะถูกเก็บใน IndexedDB พร้อม `client_uuid` (UUIDv4) และ `client_updated_at` เมื่อเครือข่ายกลับมา ระบบจะส่งไปที่ `POST /api/v1/sync/batch` พร้อม Header `X-Idempotency-Key` เพื่อป้องกันข้อมูลซ้ำซ้อน และใช้กลยุทธ์ *Server-Wins with Client Audit Log*
- **Image Compression on Edge:** ภาพถ่ายใบเสร็จปุ๋ย ใบทุเรียน เช็คอิน หรือกิจกรรมภาคสนาม จะถูกบีบอัดฝั่งเบราว์เซอร์ด้วย Canvas API (ความกว้างสูงสุด 1280px, WebP/JPEG คุณภาพ 0.75, **ขนาดไม่เกิน 350 KB/ภาพ**) ก่อนเก็บลง IndexedDB และอัปโหลด

---

## 2. โครงสร้างฐานข้อมูลแบบนอร์มัลไลซ์ (Normalized Database Schema - 3NF)

ฐานข้อมูลออกแบบตามมาตรฐาน Third Normal Form (3NF) ใช้เอนจิน `InnoDB` ชุดอักขระ `utf8mb4_unicode_ci` รองรับ **Soft-Delete (`is_active`, `deleted_at`)** สำหรับข้อมูลหลักทุกตารางใน Admin CMS รวมทั้งสิ้น **34 ตาราง** ครอบคลุมทั้ง 5 กิจกรรม ทีมคณะทำงาน LEQs 6 ท่าน และวงจรบริการวิชาการแบบไดนามิก

### 2.1 แผนภาพความสัมพันธ์ข้อมูล (Entity Relationship Diagram - ERD)

```mermaid
erDiagram
    project_settings ||--o{ communities : "configures_scope"
    communities ||--o{ community_enterprises : "hosts"
    communities ||--o{ target_groups : "defines_groups"
    communities ||--o{ users : "belongs_to"
    users ||--o| team_profiles : "featured_as"
    community_enterprises ||--o{ users : "has_members"
    target_groups ||--o{ activity_registrations : "categorizes"

    activities ||--o{ pr_announcements : "promoted_by"
    activities ||--o{ activity_registrations : "receives_applicants"
    activities ||--o{ field_events : "schedules_field_ops"
    pr_announcements ||--o{ media_gallery : "displays"
    field_events ||--o{ field_checkins : "tracks_attendance"
    field_events ||--o{ dynamic_form_submissions : "collects_field_data"
    dynamic_form_templates ||--o{ dynamic_form_submissions : "validates"

    users ||--o{ durian_plots : "owns"
    durian_plots ||--o{ soil_leaf_analyses : "tested_in"
    soil_leaf_analyses ||--o{ ai_recommendations : "generates"
    durian_plots ||--o{ fertilizer_logs : "records"
    ai_recommendations ||--o{ fertilizer_logs : "guides"

    bionplus_batches ||--o{ bionplus_qc_tests : "verified_by"
    bionplus_batches ||--o{ bionplus_distributions : "distributed_via"
    users ||--o{ bionplus_distributions : "receives"

    communities ||--o{ rcbd_trials : "hosts_site"
    rcbd_trials ||--o{ rcbd_plot_units : "contains_16_units"
    rcbd_plot_units ||--o{ rcbd_measurements : "measured_W0_to_W16"
    rcbd_trials ||--o{ rcbd_anova_results : "analyzed_into"

    communities ||--o{ training_cohorts : "hosts_cohort"
    training_cohorts ||--o{ training_enrollments : "enrolls"
    training_enrollments ||--o{ pre_post_assessments : "evaluated_by"
    users ||--o{ social_engineer_records : "authors"
    users ||--o{ gvh_surveys : "responds"
```

### 2.2 คำสั่งสร้างตารางฐานข้อมูล (SQL DDL Definitions)

#### กลุ่มที่ 1: การตั้งค่าระบบไดนามิก ข้อมูลหลัก ชุมชน กลุ่มเป้าหมาย และผู้ใช้งาน (Dynamic Master Data & Auth)

```sql
CREATE DATABASE IF NOT EXISTS acadserv2027
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE acadserv2027;

-- 1. การตั้งค่าโครงการและค่าเป้าหมาย KPI แบบไดนามิก (แก้ไขได้ใน Admin CMS ไม่มี Hardcode)
CREATE TABLE project_settings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(80) NOT NULL UNIQUE COMMENT 'เช่น project_title, fiscal_year, kpi_gvh_pct, kpi_sroi_min, kpi_n_red_pct',
    setting_group ENUM('project_meta','kpi_targets','pr_branding','system_rules') NOT NULL,
    value_text TEXT NULL,
    value_json JSON NULL,
    description_th VARCHAR(255) NULL,
    updated_by INT UNSIGNED NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. พื้นที่ชุมชนและภาคี MOU (Dynamic CRUD + Soft-Delete)
CREATE TABLE communities (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(30) NOT NULL UNIQUE COMMENT 'ตั้งต้น: BO_PHLOI_TRAT, CHANG_KHAM_CHAN (เพิ่มชุมชนใหม่ได้ตลอด)',
    name_th VARCHAR(150) NOT NULL,
    moo VARCHAR(20) NOT NULL,
    subdistrict VARCHAR(100) NOT NULL,
    district VARCHAR(100) NOT NULL,
    province VARCHAR(100) NOT NULL,
    mou_partner_name VARCHAR(150) NOT NULL COMMENT 'เช่น ทต.บ่อพลอย / ทต.ช้างข้าม',
    mou_signed_date DATE NULL,
    target_farmers INT UNSIGNED NOT NULL DEFAULT 30,
    center_lat DECIMAL(10,7) NULL,
    center_lng DECIMAL(10,7) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    deleted_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_comm_active (is_active, deleted_at)
) ENGINE=InnoDB;

-- 3. กลุ่มวิสาหกิจชุมชน (Dynamic CRUD + Soft-Delete)
CREATE TABLE community_enterprises (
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
    CONSTRAINT fk_ce_community FOREIGN KEY (community_id) REFERENCES communities(id)
) ENGINE=InnoDB;

-- 4. กลุ่มเป้าหมายโครงการแบบไดนามิก (เกษตรกร, วิสาหกิจชุมชน, นศ.วิศวกรสังคม, รายวิชาบูรณาการ)
CREATE TABLE target_groups (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    group_code VARCHAR(40) NOT NULL UNIQUE COMMENT 'เช่น GRP-FARMER-TRAT, GRP-CE-TRAT, GRP-SE-4103701',
    name_th VARCHAR(180) NOT NULL,
    group_type ENUM('farmer','community_enterprise','social_engineer','integrated_course','mou_partner','other') NOT NULL,
    community_id INT UNSIGNED NULL,
    enterprise_id INT UNSIGNED NULL,
    course_code VARCHAR(20) NULL COMMENT 'เช่น 4103701, 4104601, 4014973',
    target_count INT UNSIGNED NOT NULL DEFAULT 0,
    dedup_parent_group_id INT UNSIGNED NULL COMMENT 'ชี้ไปยังกลุ่มแม่เพื่อไม่นับซ้ำ (เช่น วิสาหกิจ 15 ครัวเรือนอยู่ในเกษตรกรตราด 30 ราย)',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    deleted_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_tg_type_active (group_type, is_active, deleted_at),
    CONSTRAINT fk_tg_comm FOREIGN KEY (community_id) REFERENCES communities(id),
    CONSTRAINT fk_tg_ce FOREIGN KEY (enterprise_id) REFERENCES community_enterprises(id),
    CONSTRAINT fk_tg_parent FOREIGN KEY (dedup_parent_group_id) REFERENCES target_groups(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 5. ผู้ใช้งานระบบทั้ง 6 บทบาท (รองรับ PIN 6 หลักสำหรับเกษตรกร + Email/Password สำหรับเจ้าหน้าที่)
CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(60) NOT NULL UNIQUE COMMENT 'เบอร์โทรสำหรับเกษตรกร หรือ username สำหรับบุคลากร/นศ.',
    full_name VARCHAR(150) NOT NULL,
    role ENUM('pi_admin','researcher','social_engineer','enterprise_lead','farmer','executive_mou') NOT NULL,
    phone VARCHAR(20) NULL,
    email VARCHAR(120) NULL UNIQUE,
    password_hash VARCHAR(255) NULL COMMENT 'Argon2id/Bcrypt สำหรับเจ้าหน้าที่/นศ./ผู้บริหาร',
    pin_hash VARCHAR(255) NULL COMMENT 'Bcrypt PIN 6 หลัก สำหรับเกษตรกรเข้าใช้งานง่าย',
    community_id INT UNSIGNED NULL,
    enterprise_id INT UNSIGNED NULL COMMENT 'ระบุเมื่อเป็นสมาชิกวิสาหกิจ 15 ครัวเรือน เพื่อไม่นับซ้ำในยอด 60 ราย',
    target_group_id INT UNSIGNED NULL,
    is_enterprise_member TINYINT(1) NOT NULL DEFAULT 0,
    student_id VARCHAR(20) NULL COMMENT 'รหัสนักศึกษาวิศวกรสังคม 12 คน',
    student_major VARCHAR(100) NULL COMMENT 'จุลชีววิทยา / ฟิสิกส์และเกษตรดิจิทัล',
    pdpa_consent_accepted TINYINT(1) NOT NULL DEFAULT 0,
    pdpa_consent_at DATETIME NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    deleted_at DATETIME NULL,
    last_login_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_users_role_comm (role, community_id, is_active),
    INDEX idx_users_enterprise (enterprise_id, is_enterprise_member),
    CONSTRAINT fk_users_community FOREIGN KEY (community_id) REFERENCES communities(id),
    CONSTRAINT fk_users_enterprise FOREIGN KEY (enterprise_id) REFERENCES community_enterprises(id),
    CONSTRAINT fk_users_tgroup FOREIGN KEY (target_group_id) REFERENCES target_groups(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 6. เซสชันและ Refresh Token
CREATE TABLE user_sessions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    device_info VARCHAR(255) NULL,
    ip_address VARCHAR(45) NULL,
    expires_at DATETIME NOT NULL,
    revoked_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_sessions_user_exp (user_id, expires_at),
    CONSTRAINT fk_sessions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 7. ทำเนียบคณะทำงานโครงการทีม LEQs (Dynamic CRUD ใน Admin CMS + นำเข้า/ซิงก์ JSON จาก LOQs-xAI2027/data/team_profiles.json)
CREATE TABLE team_profiles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(40) NOT NULL UNIQUE COMMENT 'jirapat, chewa, nantaporn, namonrak, atthakorn, niphat',
    user_id INT UNSIGNED NULL UNIQUE COMMENT 'ผูกบัญชีผู้ใช้จริงเพื่อเชื่อม RBAC (pi_admin / researcher)',
    name_th VARCHAR(150) NOT NULL,
    name_en VARCHAR(150) NULL,
    project_role VARCHAR(180) NOT NULL COMMENT 'บทบาทในโครงการ AcadServ2027',
    leqs_sphere VARCHAR(60) NOT NULL COMMENT 'PEDOSPHERE, EDGE xAIoT, HYDROSPHERE, BIOSPHERE, CLIMATE & CARBON, ATMOSPHERE',
    department VARCHAR(150) NOT NULL,
    faculty VARCHAR(150) NOT NULL DEFAULT 'คณะวิทยาศาสตร์และเทคโนโลยี มหาวิทยาลัยราชภัฏรำไพพรรณี',
    accent_color CHAR(7) NOT NULL DEFAULT '#10b981' COMMENT 'สีประจำตัว Hex สำหรับการ์ดโปรไฟล์และแท็ก',
    photo_path VARCHAR(255) NOT NULL COMMENT 'ซิงก์จาก LOQs-xAI2027/assets/images/team/',
    bio TEXT NULL,
    research_areas_json JSON NULL COMMENT 'รายการความเชี่ยวชาญและหน้าที่รับผิดชอบในโมดูลวิทยาศาสตร์',
    display_order TINYINT UNSIGNED NOT NULL DEFAULT 1,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    deleted_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_team_order_active (display_order, is_active, deleted_at),
    CONSTRAINT fk_team_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
```

#### ข้อมูลตั้งต้นตาราง `team_profiles` (คณะทำงาน LEQs 6 ท่าน — ซิงก์จาก `LOQs-xAI2027/data/team_profiles.json`)

| ลำดับ | `slug` | ชื่อ-สกุล (`name_th`) | บทบาทในโครงการ (`project_role`) | LEQs Sphere | สาขาวิชา / ภาควิชา | RBAC Role | ไฟล์รูปภาพ (`photo_path`) | สี (`accent_color`) |
| :---: | :--- | :--- | :--- | :--- | :--- | :---: | :--- | :---: |
| 1 | `jirapat` | ผศ.ดร.จิรภัทร จันทมาลี | หัวหน้าโครงการ (PI): ปฐพีวิทยา, Bio-NPlus (`PND2-3`+`SND3-3`) และแปลง RCBD | `PEDOSPHERE` | สาขาวิชาจุลชีววิทยา | `pi_admin` | `assets/images/team/speaker_jiraporn.png` | `#f97316` |
| 2 | `chewa` | ผศ.ดร.ชีวะ ทัศนา | ผู้ร่วมรับผิดชอบ & สถาปนิกเกษตรแม่นยำ/AI: ระบบ AI, Admin CMS, ANOVA/DMRT, GVH/SROI | `EDGE xAIoT` | สาขาวิชาฟิสิกส์ | `pi_admin` | `assets/images/team/speaker_chewa.png` | `#10b981` |
| 3 | `nantaporn` | รศ.ดร.นันทพร มูลรังษี | หัวหน้าทีมวิจัย LEQs × xAI & ผู้เชี่ยวชาญเคมีวิเคราะห์: ตรวจดิน-ใบ, ชุดสีสมาร์ตโฟน, สอบเทียบเซนเซอร์ | `HYDROSPHERE` | สาขาวิชาเคมีประยุกต์ | `researcher` | `assets/images/team/speaker_nantaporn.png` | `#f59e0b` |
| 4 | `namonrak` | ผศ.ดร.ณมนรัก คำฉัตร | ผู้ร่วมวิจัย/วิทยากรชีวมณฑล: ระยะทุเรียน (`S1–S6`), แตกใบอ่อน (`leaf_flush_score`), นิเวศแปลงสวน | `BIOSPHERE` | ภาควิชาชีววิทยา | `researcher` | `assets/images/team/speaker_namonruk.png` | `#ec4899` |
| 5 | `atthakorn` | ผศ.อรรถกร คำฉัตร | ผู้ร่วมวิจัย/วิทยากรสิ่งแวดล้อม & Climate: ผลกระทบ SDG 13/15, ลดก๊าซ $N_2O$, แนวทาง LESS/T-VER | `CLIMATE & CARBON` | สาขาวิชาวิทยาศาสตร์สิ่งแวดล้อม | `researcher` | `assets/images/team/speaker_attaporn.png` | `#06b6d4` |
| 6 | `niphat` | รศ.ดร.นิภัทร เปี่ยมอรุณ | ผู้ร่วมวิจัย/วิทยากรบรรยากาศ & คาร์บอนฟุตพริ้นท์: ประเมิน Carbon Footprint และสภาพอากาศจุลภาค/VPD | `ATMOSPHERE` | สาขาวิชาเคมีประยุกต์ | `researcher` | `assets/images/team/speaker_niphat.png` | `#a855f7` |

> *หมายเหตุ: ทำงานร่วมกับนักศึกษาวิศวกรสังคม 12 คน (สาขาจุลชีววิทยา และฟิสิกส์/เกษตรดิจิทัล) บูรณาการ 3 รายวิชา (`4103701`, `4104601`, `4014973`) และสามารถเพิ่ม/แก้ไข/จัดลำดับสมาชิกได้แบบไดนามิกผ่าน Admin CMS หรือปุ่ม Sync JSON จาก `LOQs-xAI2027/data/team_profiles.json`*

#### กลุ่มที่ 2: ระบบจัดการหลังบ้าน ประชาสัมพันธ์ รับสมัครออนไลน์ ลงพื้นที่ และฟอร์มเก็บข้อมูลไดนามิก (Admin CMS & Academic Service Lifecycle)

```sql
-- 7. ตารางกิจกรรมบริการวิชาการแบบไดนามิก (รองรับทั้ง 5 กิจกรรมหลักและกิจกรรมย่อย/รุ่นอบรมที่เพิ่มใหม่)
CREATE TABLE activities (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    activity_code VARCHAR(30) NOT NULL UNIQUE COMMENT 'เช่น ACT1-AI, ACT4-TRAT-01',
    activity_no TINYINT UNSIGNED NOT NULL COMMENT 'กลุ่มกิจกรรมหลัก 1-5 หรือเพิ่มใหม่',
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
    custom_form_schema_json JSON NULL COMMENT 'ฟิลด์รับสมัครเพิ่มเติมกำหนดเองใน Admin CMS',
    qr_checkin_token CHAR(32) NOT NULL UNIQUE,
    is_public TINYINT(1) NOT NULL DEFAULT 1,
    status ENUM('draft','open','ongoing','completed','cancelled') NOT NULL DEFAULT 'draft',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    deleted_at DATETIME NULL,
    created_by INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_act_status_public (status, is_public, is_active),
    CONSTRAINT fk_act_comm FOREIGN KEY (community_id) REFERENCES communities(id),
    CONSTRAINT fk_act_creator FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- 8. ระบบประชาสัมพันธ์ ข่าวสาร และประกาศกิจกรรม (Public PR & Content CMS)
CREATE TABLE pr_announcements (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(140) NOT NULL UNIQUE,
    activity_id INT UNSIGNED NULL,
    title_th VARCHAR(220) NOT NULL,
    summary_th VARCHAR(500) NULL,
    body_html MEDIUMTEXT NOT NULL,
    category ENUM('news','event','press_release','manual_update','results') NOT NULL DEFAULT 'news',
    cover_image_path VARCHAR(255) NULL,
    qr_share_token CHAR(32) NOT NULL UNIQUE,
    publish_status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
    published_at DATETIME NULL,
    is_pinned TINYINT(1) NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    deleted_at DATETIME NULL,
    created_by INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_pr_status_pub (publish_status, published_at, is_active),
    CONSTRAINT fk_pr_activity FOREIGN KEY (activity_id) REFERENCES activities(id) ON DELETE SET NULL,
    CONSTRAINT fk_pr_creator FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- 9. คลังภาพ แบนเนอร์ โปสเตอร์ และสื่อกิจกรรม (Media Gallery)
CREATE TABLE media_gallery (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    announcement_id INT UNSIGNED NULL,
    activity_id INT UNSIGNED NULL,
    field_event_id INT UNSIGNED NULL,
    media_type ENUM('banner','poster','photo','video_link','document') NOT NULL DEFAULT 'photo',
    file_path VARCHAR(255) NOT NULL,
    caption_th VARCHAR(255) NULL,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    is_public TINYINT(1) NOT NULL DEFAULT 1,
    uploaded_by INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_media_ann_act (announcement_id, activity_id),
    CONSTRAINT fk_media_ann FOREIGN KEY (announcement_id) REFERENCES pr_announcements(id) ON DELETE CASCADE,
    CONSTRAINT fk_media_act FOREIGN KEY (activity_id) REFERENCES activities(id) ON DELETE CASCADE,
    CONSTRAINT fk_media_uploader FOREIGN KEY (uploaded_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- 10. ระบบรับสมัครเข้าร่วมกิจกรรมออนไลน์ พร้อมตัดซ้ำอัตโนมัติ คิวสำรอง และ QR e-Ticket
CREATE TABLE activity_registrations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    activity_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NULL COMMENT 'ผูกบัญชีผู้ใช้หากมี หรือสร้างบัญชีเกษตรกรอัตโนมัติเมื่ออนุมัติ',
    applicant_name VARCHAR(150) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    community_id INT UNSIGNED NULL,
    target_group_id INT UNSIGNED NULL,
    dedup_key VARCHAR(80) NOT NULL COMMENT 'normalize(phone) เพื่อป้องกันการนับซ้ำข้ามกลุ่มเกษตรกร/วิสาหกิจ',
    status ENUM('pending','approved','waitlisted','rejected','cancelled') NOT NULL DEFAULT 'pending',
    qr_ticket_token CHAR(32) NOT NULL UNIQUE COMMENT 'QR e-Ticket ประจำตัวผู้สมัครสำหรับสแกนเข้างาน',
    answers_json JSON NULL,
    pdpa_consent_accepted TINYINT(1) NOT NULL DEFAULT 1,
    approved_by INT UNSIGNED NULL,
    approved_at DATETIME NULL,
    checked_in_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_act_dedup (activity_id, dedup_key),
    INDEX idx_reg_status (activity_id, status),
    CONSTRAINT fk_reg_act FOREIGN KEY (activity_id) REFERENCES activities(id) ON DELETE CASCADE,
    CONSTRAINT fk_reg_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_reg_comm FOREIGN KEY (community_id) REFERENCES communities(id),
    CONSTRAINT fk_reg_tg FOREIGN KEY (target_group_id) REFERENCES target_groups(id) ON DELETE SET NULL,
    CONSTRAINT fk_reg_approver FOREIGN KEY (approved_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- 11. ตารางนัดหมายลงพื้นที่จัดกิจกรรมและเก็บข้อมูลภาคสนาม (Field Events)
CREATE TABLE field_events (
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
    lead_user_id INT UNSIGNED NOT NULL,
    status ENUM('scheduled','ongoing','completed','cancelled') NOT NULL DEFAULT 'scheduled',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    deleted_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_fe_comm_date (community_id, event_date),
    CONSTRAINT fk_fe_act FOREIGN KEY (activity_id) REFERENCES activities(id) ON DELETE SET NULL,
    CONSTRAINT fk_fe_comm FOREIGN KEY (community_id) REFERENCES communities(id),
    CONSTRAINT fk_fe_lead FOREIGN KEY (lead_user_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- 12. บันทึกการลงเวลา/เช็คอินภาคสนามด้วย GPS หรือสแกน QR (รองรับ Offline Sync)
CREATE TABLE field_checkins (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    field_event_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NULL,
    registration_id INT UNSIGNED NULL,
    checkin_method ENUM('qr_scan','gps_self','staff_manual') NOT NULL DEFAULT 'qr_scan',
    gps_lat DECIMAL(10,7) NULL,
    gps_lng DECIMAL(10,7) NULL,
    photo_path VARCHAR(255) NULL COMMENT 'บีบอัด <= 350 KB',
    checked_in_by INT UNSIGNED NULL,
    checked_in_at DATETIME NOT NULL,
    client_uuid CHAR(36) NULL UNIQUE,
    INDEX idx_fchk_event (field_event_id, checked_in_at),
    CONSTRAINT fk_fchk_event FOREIGN KEY (field_event_id) REFERENCES field_events(id) ON DELETE CASCADE,
    CONSTRAINT fk_fchk_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_fchk_reg FOREIGN KEY (registration_id) REFERENCES activity_registrations(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 13. แม่แบบฟอร์มเก็บข้อมูลภาคสนามแบบไดนามิก (Dynamic Survey / Form Builder)
CREATE TABLE dynamic_form_templates (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    form_code VARCHAR(40) NOT NULL UNIQUE,
    title_th VARCHAR(200) NOT NULL,
    module_type ENUM('soil_leaf','rcbd','social_engineer','pre_post','gvh','fertilizer_log','custom') NOT NULL DEFAULT 'custom',
    schema_json JSON NOT NULL COMMENT 'นิยามฟิลด์ ชนิดข้อมูล เงื่อนไข validation สำหรับเรนเดอร์บน PWA',
    version INT UNSIGNED NOT NULL DEFAULT 1,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    deleted_at DATETIME NULL,
    created_by INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_dft_creator FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- 14. ข้อมูลคำตอบที่เก็บจากฟอร์มไดนามิกภาคสนาม (รองรับ Offline Sync + บีบอัดภาพ <= 350 KB)
CREATE TABLE dynamic_form_submissions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    template_id INT UNSIGNED NOT NULL,
    field_event_id INT UNSIGNED NULL,
    community_id INT UNSIGNED NULL,
    target_group_id INT UNSIGNED NULL,
    submitted_by INT UNSIGNED NOT NULL,
    payload_json JSON NOT NULL,
    gps_lat DECIMAL(10,7) NULL,
    gps_lng DECIMAL(10,7) NULL,
    photo_paths_json JSON NULL,
    client_uuid CHAR(36) NULL UNIQUE,
    submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_dfs_tpl_comm (template_id, community_id),
    CONSTRAINT fk_dfs_tpl FOREIGN KEY (template_id) REFERENCES dynamic_form_templates(id),
    CONSTRAINT fk_dfs_fe FOREIGN KEY (field_event_id) REFERENCES field_events(id) ON DELETE SET NULL,
    CONSTRAINT fk_dfs_comm FOREIGN KEY (community_id) REFERENCES communities(id),
    CONSTRAINT fk_dfs_tg FOREIGN KEY (target_group_id) REFERENCES target_groups(id) ON DELETE SET NULL,
    CONSTRAINT fk_dfs_user FOREIGN KEY (submitted_by) REFERENCES users(id)
) ENGINE=InnoDB;
```

#### กลุ่มที่ 3: กิจกรรมที่ 1 — แปลงทุเรียน ผลวิเคราะห์ดิน-ใบ ระบบแนะนำปุ๋ย AI และบันทึกการใช้ปุ๋ย

```sql
-- 15. ข้อมูลแปลงสวนทุเรียนเฉพาะแปลง
CREATE TABLE durian_plots (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    plot_code VARCHAR(30) NOT NULL UNIQUE COMMENT 'เช่น BP-001, CK-001',
    farmer_id INT UNSIGNED NOT NULL,
    community_id INT UNSIGNED NOT NULL,
    plot_name VARCHAR(120) NOT NULL,
    area_rai DECIMAL(8,2) NOT NULL,
    tree_count INT UNSIGNED NOT NULL,
    avg_tree_age_years DECIMAL(4,1) NOT NULL,
    cultivar VARCHAR(60) NOT NULL DEFAULT 'หมอนทอง',
    phenological_stage ENUM('S1_RECOVERY','S2_LEAF_FLUSH','S3_PRE_FLOWER','S4_FLOWER_SET','S5_FRUIT_DEV','S6_MATURITY') NOT NULL DEFAULT 'S1_RECOVERY',
    baseline_chem_n_kg_per_rai DECIMAL(8,2) NULL COMMENT 'ฐานการใช้ไนโตรเจนเคมีเดิมก่อนโครงการ',
    baseline_chem_cost_per_rai DECIMAL(10,2) NULL COMMENT 'ฐานต้นทุนปุ๋ยเคมีเดิม (บาท/ไร่/ปี)',
    gps_lat DECIMAL(10,7) NULL,
    gps_lng DECIMAL(10,7) NULL,
    client_uuid CHAR(36) NULL UNIQUE COMMENT 'รองรับ Offline PWA Sync',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    deleted_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_plots_farmer (farmer_id),
    INDEX idx_plots_comm (community_id),
    CONSTRAINT fk_plots_farmer FOREIGN KEY (farmer_id) REFERENCES users(id),
    CONSTRAINT fk_plots_comm FOREIGN KEY (community_id) REFERENCES communities(id)
) ENGINE=InnoDB;

-- 16. ผลวิเคราะห์ดินและใบ (ทั้งจากชุดทดสอบภาคสนาม Soil Kit และห้องปฏิบัติการ)
CREATE TABLE soil_leaf_analyses (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    plot_id INT UNSIGNED NOT NULL,
    sample_code VARCHAR(40) NULL UNIQUE,
    source_type ENUM('field_soil_kit','lab_analysis') NOT NULL DEFAULT 'field_soil_kit',
    sampled_date DATE NOT NULL,
    soil_n_mg_kg DECIMAL(8,2) NULL COMMENT 'Available/Total N (mg/kg)',
    soil_p_mg_kg DECIMAL(8,2) NULL COMMENT 'Extractable P (Bray II, mg/kg)',
    soil_k_mg_kg DECIMAL(8,2) NULL COMMENT 'Exchangeable K (mg/kg)',
    soil_om_pct DECIMAL(5,2) NULL COMMENT 'Organic Matter (%)',
    soil_ph DECIMAL(4,2) NULL COMMENT 'pH (1:1 H2O)',
    leaf_n_pct DECIMAL(5,2) NULL COMMENT 'Leaf Nitrogen (%)',
    rhizosphere_cfu_log10 DECIMAL(5,2) NULL COMMENT 'log10 CFU/g soil',
    recorded_by INT UNSIGNED NOT NULL,
    client_uuid CHAR(36) NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_soil_plot_date (plot_id, sampled_date),
    CONSTRAINT fk_soil_plot FOREIGN KEY (plot_id) REFERENCES durian_plots(id) ON DELETE CASCADE,
    CONSTRAINT fk_soil_recorder FOREIGN KEY (recorded_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- 17. คำแนะนำการจัดการธาตุอาหารเฉพาะแปลงด้วย AI (สอดคล้องกับ docs/02)
CREATE TABLE ai_recommendations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    plot_id INT UNSIGNED NOT NULL,
    analysis_id INT UNSIGNED NOT NULL,
    model_version VARCHAR(30) NOT NULL DEFAULT 'hybrid-v1.0',
    phenological_stage VARCHAR(40) NOT NULL,
    rec_n_kg_per_tree DECIMAL(6,3) NOT NULL,
    rec_p2o5_kg_per_tree DECIMAL(6,3) NOT NULL,
    rec_k2o_kg_per_tree DECIMAL(6,3) NOT NULL,
    rec_formula_text VARCHAR(255) NOT NULL COMMENT 'สูตรปุ๋ยเคมีแนะนำและอัตรา กก./ต้น และ กก./ไร่',
    bionplus_dosage_ml_per_tree DECIMAL(8,2) NOT NULL COMMENT 'อัตราการใช้ RBRU Bio-NPlus (มล./ต้น)',
    n_reduction_pct DECIMAL(5,2) NOT NULL COMMENT 'ร้อยละการลดไนโตรเจนเคมี (เป้าหมาย >= 25%)',
    est_cost_saving_pct DECIMAL(5,2) NOT NULL COMMENT 'ร้อยละการลดต้นทุนปุ๋ยเคมี/ไร่ (เป้าหมาย >= 20%)',
    est_cost_saving_thb_per_rai DECIMAL(10,2) NOT NULL,
    ph_om_advisory TEXT NULL COMMENT 'คำแนะนำการปรับปรุง pH (ปูนโดโลไมต์) และอินทรียวัตถุ',
    guardrail_flags JSON NULL COMMENT 'ธงแจ้งเตือนความเสี่ยงขาด N หรือดินกรดจัด',
    confidence_score DECIMAL(4,3) NOT NULL DEFAULT 0.900,
    input_snapshot_json JSON NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_airec_plot_created (plot_id, created_at),
    CONSTRAINT fk_airec_plot FOREIGN KEY (plot_id) REFERENCES durian_plots(id) ON DELETE CASCADE,
    CONSTRAINT fk_airec_analysis FOREIGN KEY (analysis_id) REFERENCES soil_leaf_analyses(id)
) ENGINE=InnoDB;

-- 18. บันทึกการซื้อและใช้ปุ๋ยจริงของเกษตรกร (หลักฐาน Audit Trail สำหรับ SROI)
CREATE TABLE fertilizer_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    plot_id INT UNSIGNED NOT NULL,
    recommendation_id INT UNSIGNED NULL,
    log_type ENUM('purchase','application') NOT NULL,
    action_date DATE NOT NULL,
    fertilizer_name VARCHAR(120) NOT NULL,
    is_biofertilizer TINYINT(1) NOT NULL DEFAULT 0,
    quantity_kg_or_l DECIMAL(8,2) NOT NULL,
    n_element_kg DECIMAL(8,3) NULL COMMENT 'ปริมาณธาตุไนโตรเจนบริสุทธิ์ (กก.)',
    total_cost_thb DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    receipt_photo_path VARCHAR(255) NULL COMMENT 'ภาพใบเสร็จรับเงินเพื่อตรวจสอบ SROI (<= 350 KB)',
    verified_by INT UNSIGNED NULL,
    verified_at DATETIME NULL,
    recorded_by INT UNSIGNED NOT NULL,
    client_uuid CHAR(36) NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_flog_plot_date (plot_id, action_date),
    INDEX idx_flog_verify (verified_by, log_type),
    CONSTRAINT fk_flog_plot FOREIGN KEY (plot_id) REFERENCES durian_plots(id) ON DELETE CASCADE,
    CONSTRAINT fk_flog_rec FOREIGN KEY (recommendation_id) REFERENCES ai_recommendations(id) ON DELETE SET NULL,
    CONSTRAINT fk_flog_recorder FOREIGN KEY (recorded_by) REFERENCES users(id),
    CONSTRAINT fk_flog_verifier FOREIGN KEY (verified_by) REFERENCES users(id)
) ENGINE=InnoDB;
```

#### กลุ่มที่ 4: กิจกรรมที่ 2 — การผลิต ควบคุมคุณภาพ (QC) และกระจายปุ๋ยชีวภาพ RBRU Bio-NPlus

```sql
-- 19. รุ่นการผลิตปุ๋ยชีวภาพ RBRU Bio-NPlus (300 ชุดห้องแล็บ + >=3 รุ่นวิสาหกิจชุมชน)
CREATE TABLE bionplus_batches (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    batch_code VARCHAR(40) NOT NULL UNIQUE COMMENT 'เช่น BNP-LAB-7001 หรือ BNP-CE-7001',
    qr_token CHAR(32) NOT NULL UNIQUE COMMENT 'สำหรับสแกน QR ตรวจสอบย้อนกลับ',
    producer_type ENUM('lab_rbru','community_enterprise') NOT NULL,
    enterprise_id INT UNSIGNED NULL,
    strain_formula ENUM('consortium_pnd23_snd33','pnd23_only') NOT NULL DEFAULT 'consortium_pnd23_snd33'
        COMMENT 'P. vlassakiae PND2-3 + A. nematophilus SND3-3',
    medium_type VARCHAR(100) NOT NULL DEFAULT 'Modified Molasses Medium',
    sets_produced INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'จำนวนชุดพร้อมใช้ที่ผลิตได้',
    volume_liters DECIMAL(8,2) NOT NULL DEFAULT 0.00,
    production_date DATE NOT NULL,
    expiry_date DATE NOT NULL,
    qc_status ENUM('pending','passed','failed','quarantined') NOT NULL DEFAULT 'pending',
    produced_by INT UNSIGNED NOT NULL,
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_batch_type_status (producer_type, qc_status),
    CONSTRAINT fk_batch_enterprise FOREIGN KEY (enterprise_id) REFERENCES community_enterprises(id),
    CONSTRAINT fk_batch_producer FOREIGN KEY (produced_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- 20. ผลการตรวจสอบคุณภาพ 20 ตัวอย่างและรุ่นขยายเชื้อวิสาหกิจ
CREATE TABLE bionplus_qc_tests (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    batch_id INT UNSIGNED NOT NULL,
    test_code VARCHAR(40) NOT NULL UNIQUE,
    test_date DATE NOT NULL,
    viable_cfu_per_ml DECIMAL(14,2) NOT NULL COMMENT 'เกณฑ์ผ่าน >= 1.0e8 CFU/mL',
    ammonium_mg_l DECIMAL(8,2) NOT NULL COMMENT 'ปริมาณแอมโมเนียมที่ผลิตได้ (mg/L)',
    contamination_free TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1=ปราศจากเชื้อปนเปื้อน',
    biosafety_verified TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Non-hemolytic & Non-pathogenic',
    shelf_life_days INT UNSIGNED NULL COMMENT 'อายุการเก็บรักษาที่ยังคงสภาพ',
    ph_value DECIMAL(4,2) NULL,
    overall_pass TINYINT(1) NOT NULL,
    tester_id INT UNSIGNED NOT NULL,
    lab_report_path VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_qc_batch_pass (batch_id, overall_pass),
    CONSTRAINT fk_qc_batch FOREIGN KEY (batch_id) REFERENCES bionplus_batches(id) ON DELETE CASCADE,
    CONSTRAINT fk_qc_tester FOREIGN KEY (tester_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- 21. การเบิกจ่ายและส่งมอบชุดปุ๋ยชีวภาพแก่เกษตรกรและแปลงทดลอง
CREATE TABLE bionplus_distributions (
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
    CONSTRAINT fk_dist_batch FOREIGN KEY (batch_id) REFERENCES bionplus_batches(id),
    CONSTRAINT fk_dist_recipient FOREIGN KEY (recipient_user_id) REFERENCES users(id),
    CONSTRAINT fk_dist_issuer FOREIGN KEY (issued_by) REFERENCES users(id)
) ENGINE=InnoDB;
```

#### กลุ่มที่ 5: กิจกรรมที่ 3 — แปลงทดลองภาคสนามแบบ RCBD (2 พื้นที่ × 4 กรรมวิธี × 4 ต้น × 16 สัปดาห์)

```sql
-- 22. โครงการแปลงทดลอง RCBD (รองรับหลายพื้นที่แบบไดนามิกตามตาราง communities)
CREATE TABLE rcbd_trials (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    trial_code VARCHAR(30) NOT NULL UNIQUE COMMENT 'RCBD-TRAT-70, RCBD-CHAN-70',
    community_id INT UNSIGNED NOT NULL,
    plot_id INT UNSIGNED NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    duration_weeks TINYINT UNSIGNED NOT NULL DEFAULT 16,
    lead_researcher_id INT UNSIGNED NOT NULL,
    status ENUM('planned','active','completed') NOT NULL DEFAULT 'planned',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_rcbd_comm FOREIGN KEY (community_id) REFERENCES communities(id),
    CONSTRAINT fk_rcbd_plot FOREIGN KEY (plot_id) REFERENCES durian_plots(id),
    CONSTRAINT fk_rcbd_lead FOREIGN KEY (lead_researcher_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- 23. หน่วยทดลอง (4 บล็อก/ซ้ำ x 4 กรรมวิธี T1-T4 = 16 ต้นต่อพื้นที่)
CREATE TABLE rcbd_plot_units (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    trial_id INT UNSIGNED NOT NULL,
    block_rep TINYINT UNSIGNED NOT NULL COMMENT 'บล็อกซ้ำที่ 1-4',
    treatment_code ENUM('T1','T2','T3','T4') NOT NULL
        COMMENT 'T1=Control, T2=-25%+Bio-NPlus, T3=-25%+PND2-3, T4=-25%+DOA PGPR',
    tree_tag VARCHAR(30) NOT NULL COMMENT 'รหัสป้ายต้นทุเรียน เช่น BP-B1-T2',
    gps_lat DECIMAL(10,7) NULL,
    gps_lng DECIMAL(10,7) NULL,
    UNIQUE KEY uq_rcbd_unit (trial_id, block_rep, treatment_code),
    CONSTRAINT fk_unit_trial FOREIGN KEY (trial_id) REFERENCES rcbd_trials(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 24. ข้อมูลการติดตามวัดผลทุก 4 สัปดาห์ (W0, W4, W8, W12, W16) รวม 48 ตัวอย่างดิน-ใบ
CREATE TABLE rcbd_measurements (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    unit_id INT UNSIGNED NOT NULL,
    week_no TINYINT UNSIGNED NOT NULL COMMENT '0, 4, 8, 12, 16',
    measured_date DATE NOT NULL,
    soil_avail_n DECIMAL(8,2) NULL COMMENT 'Available N (mg/kg)',
    soil_ext_p DECIMAL(8,2) NULL COMMENT 'Extractable P (mg/kg)',
    soil_exch_k DECIMAL(8,2) NULL COMMENT 'Exchangeable K (mg/kg)',
    soil_om_pct DECIMAL(5,2) NULL COMMENT 'Organic Matter (%)',
    soil_ph DECIMAL(4,2) NULL,
    leaf_n_pct DECIMAL(5,2) NULL COMMENT 'Leaf N (%)',
    rhizosphere_cfu_log10 DECIMAL(5,2) NULL COMMENT 'ประชากรแบคทีเรียตรึงไนโตรเจน (log10 CFU/g)',
    leaf_flush_score TINYINT UNSIGNED NULL COMMENT 'คะแนนการแตกใบอ่อน 0-5',
    spad_value DECIMAL(5,2) NULL COMMENT 'ค่าความเขียวใบ SPAD สำหรับตรวจยืนยันภาวะขาด N',
    n_deficiency_symptom TINYINT(1) NOT NULL DEFAULT 0 COMMENT '0=ไม่พบอาการขาด N, 1=พบอาการขาด N',
    chem_fert_cost_per_rai DECIMAL(10,2) NULL COMMENT 'ต้นทุนปุ๋ยเคมีสะสม (บาท/ไร่)',
    lab_sample_code VARCHAR(40) NULL COMMENT 'รหัสตัวอย่างห้องแล็บ (เป้าหมายรวม 48 ตัวอย่าง)',
    photo_path VARCHAR(255) NULL,
    recorded_by INT UNSIGNED NOT NULL,
    client_uuid CHAR(36) NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_unit_week (unit_id, week_no),
    CONSTRAINT chk_week_no CHECK (week_no IN (0, 4, 8, 12, 16)),
    CONSTRAINT fk_meas_unit FOREIGN KEY (unit_id) REFERENCES rcbd_plot_units(id) ON DELETE CASCADE,
    CONSTRAINT fk_meas_recorder FOREIGN KEY (recorded_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- 25. ผลการวิเคราะห์ทางสถิติ ANOVA และ DMRT อัตโนมัติจาก Python Engine
CREATE TABLE rcbd_anova_results (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    trial_id INT UNSIGNED NOT NULL,
    variable_name VARCHAR(60) NOT NULL COMMENT 'soil_avail_n, rhizosphere_cfu_log10, leaf_n_pct, chem_fert_cost_per_rai',
    week_no TINYINT UNSIGNED NOT NULL,
    f_statistic DECIMAL(10,4) NOT NULL,
    p_value DECIMAL(10,6) NOT NULL,
    cv_pct DECIMAL(6,2) NULL,
    dmrt_groups_json JSON NOT NULL COMMENT 'ค่าเฉลี่ย SD และอักษรกลุ่ม DMRT (a, b, c) ของ T1-T4',
    t2_or_t3_beats_t1 TINYINT(1) NOT NULL DEFAULT 0,
    computed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_anova_trial_var (trial_id, variable_name, week_no),
    CONSTRAINT fk_anova_trial FOREIGN KEY (trial_id) REFERENCES rcbd_trials(id) ON DELETE CASCADE
) ENGINE=InnoDB;
```

#### กลุ่มที่ 6: กิจกรรมที่ 4 — การอบรมเกษตรกร 2 รุ่น (60 ราย) และเครื่องมือวิศวกรสังคม 4 ชนิด (12 คน / 3 รายวิชา)

```sql
-- 26. รุ่นการอบรมถ่ายทอดเทคโนโลยี (เชื่อมโยงกับตาราง activities แบบไดนามิก)
CREATE TABLE training_cohorts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    activity_id INT UNSIGNED NULL,
    cohort_code VARCHAR(30) NOT NULL UNIQUE COMMENT 'TRN-TRAT-01, TRN-CHAN-02',
    community_id INT UNSIGNED NOT NULL,
    title_th VARCHAR(200) NOT NULL,
    training_date DATE NOT NULL,
    venue VARCHAR(200) NOT NULL,
    target_participants INT UNSIGNED NOT NULL DEFAULT 30,
    manuals_allocated INT UNSIGNED NOT NULL DEFAULT 50 COMMENT 'รวม 2 รุ่น = 100 เล่ม',
    starter_kits_allocated INT UNSIGNED NOT NULL DEFAULT 30 COMMENT 'รวม 2 รุ่น = 60 ชุด',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_trn_act FOREIGN KEY (activity_id) REFERENCES activities(id) ON DELETE SET NULL,
    CONSTRAINT fk_trn_comm FOREIGN KEY (community_id) REFERENCES communities(id)
) ENGINE=InnoDB;

-- 27. การลงทะเบียนเข้าอบรมและรับชุดฝึก/คู่มือ
CREATE TABLE training_enrollments (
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
    CONSTRAINT fk_enr_cohort FOREIGN KEY (cohort_id) REFERENCES training_cohorts(id) ON DELETE CASCADE,
    CONSTRAINT fk_enr_farmer FOREIGN KEY (farmer_id) REFERENCES users(id),
    CONSTRAINT fk_enr_reg FOREIGN KEY (registration_id) REFERENCES activity_registrations(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 28. แบบทดสอบวัดความรู้และทักษะ BCG ก่อน-หลังอบรม (เป้าหมาย Post-test >= 85%)
CREATE TABLE pre_post_assessments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    enrollment_id INT UNSIGNED NOT NULL,
    assessment_type ENUM('pre','post') NOT NULL,
    score_raw DECIMAL(5,2) NOT NULL,
    max_score DECIMAL(5,2) NOT NULL DEFAULT 20.00,
    score_pct DECIMAL(5,2) NOT NULL,
    bcg_passed TINYINT(1) GENERATED ALWAYS AS (IF(score_pct >= 85.00, 1, 0)) STORED,
    answers_json JSON NULL,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_enr_type (enrollment_id, assessment_type),
    CONSTRAINT fk_assess_enr FOREIGN KEY (enrollment_id) REFERENCES training_enrollments(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 29. บันทึกเครื่องมือวิศวกรสังคม 4 ชนิด และบูรณาการ 3 รายวิชา (4103701, 4104601, 4014973)
CREATE TABLE social_engineer_records (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL,
    community_id INT UNSIGNED NOT NULL,
    course_code ENUM('4103701','4104601','4014973') NOT NULL
        COMMENT '4103701 จุลฯการเกษตร, 4104601 จุลฯสิ่งแวดล้อม, 4014973 ฟิสิกส์และเทคโนโลยีเพื่อการเกษตร',
    tool_type ENUM('fa_prathan','life_clock','timeline','actor_map') NOT NULL
        COMMENT 'ฟ้าประทาน, นาฬิกาชีวิต, ไทม์ไลน์พัฒนาการ, แผนที่คน/ภาคี',
    title VARCHAR(200) NOT NULL,
    payload_json JSON NOT NULL COMMENT 'โครงสร้างข้อมูลเฉพาะของเครื่องมือแต่ละชนิด',
    gps_lat DECIMAL(10,7) NULL,
    gps_lng DECIMAL(10,7) NULL,
    photo_paths_json JSON NULL,
    advisor_verified TINYINT(1) NOT NULL DEFAULT 0,
    verified_by INT UNSIGNED NULL,
    client_uuid CHAR(36) NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_se_course_tool (course_code, tool_type),
    CONSTRAINT fk_se_student FOREIGN KEY (student_id) REFERENCES users(id),
    CONSTRAINT fk_se_comm FOREIGN KEY (community_id) REFERENCES communities(id),
    CONSTRAINT fk_se_advisor FOREIGN KEY (verified_by) REFERENCES users(id)
) ENGINE=InnoDB;
```

#### กลุ่มที่ 7: กิจกรรมที่ 5 — การประเมิน GVH, SROI, ระบบงบประมาณไดนามิก (280,000 บาท) และ Audit Log

```sql
-- 30. แบบประเมินความสุขมวลรวมของชุมชน (GVH ตามเกณฑ์ ทปอ./CUPT เป้าหมายเพิ่มขึ้น >= 15%)
CREATE TABLE gvh_surveys (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    farmer_id INT UNSIGNED NOT NULL,
    community_id INT UNSIGNED NOT NULL,
    phase ENUM('pre','post') NOT NULL,
    domain_scores_json JSON NOT NULL COMMENT 'คะแนนรายมิติตามแบบประเมิน ทปอ.',
    total_gvh_score DECIMAL(6,2) NOT NULL,
    interviewer_id INT UNSIGNED NOT NULL,
    surveyed_at DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_gvh_farmer_phase (farmer_id, phase),
    INDEX idx_gvh_comm_phase (community_id, phase),
    CONSTRAINT fk_gvh_farmer FOREIGN KEY (farmer_id) REFERENCES users(id),
    CONSTRAINT fk_gvh_comm FOREIGN KEY (community_id) REFERENCES communities(id),
    CONSTRAINT fk_gvh_interviewer FOREIGN KEY (interviewer_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- 31. ผลการคำนวณผลตอบแทนทางสังคมจากการลงทุน (SROI เป้าหมาย >= 1.5x; อ่านงบฐานแบบไดนามิกจาก budget_tracking)
CREATE TABLE sroi_records (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    eval_code VARCHAR(30) NOT NULL UNIQUE,
    total_investment_thb DECIMAL(12,2) NOT NULL COMMENT 'คำนวณสดจาก SUM(budget_tracking.planned_amount) WHERE is_active=1 (ฐานปรับปรุง 280,000.00)',
    chem_cost_savings_thb DECIMAL(12,2) NOT NULL COMMENT 'มูลค่าต้นทุนปุ๋ยเคมีที่ลดได้จาก fertilizer_logs',
    starter_culture_value_thb DECIMAL(12,2) NOT NULL COMMENT 'มูลค่าหัวเชื้อขยายใช้เองทดแทนการซื้อเชิงพาณิชย์',
    deadweight_pct DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    attribution_pct DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    displacement_pct DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    drop_off_pct DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    discount_rate_pct DECIMAL(5,2) NOT NULL DEFAULT 3.50,
    net_social_value_thb DECIMAL(12,2) NOT NULL,
    sroi_ratio DECIMAL(6,3) NOT NULL COMMENT 'เป้าหมาย >= 1.500',
    audit_evidence_json JSON NOT NULL COMMENT 'อ้างอิง ID ของ fertilizer_logs และ bionplus_batches',
    evidence_hash CHAR(64) NULL COMMENT 'SHA-256 Hash ยืนยันความถูกต้องของหลักฐาน Audit Trail',
    computed_by INT UNSIGNED NOT NULL,
    computed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_sroi_user FOREIGN KEY (computed_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- 32. ระบบงบประมาณแบบไดนามิก (Admin CMS CRUD + Soft-Delete; ฐานปรับปรุงใหม่รวม 280,000 บาท)
CREATE TABLE budget_tracking (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    line_code VARCHAR(25) NOT NULL UNIQUE,
    activity_no TINYINT UNSIGNED NOT NULL COMMENT 'กิจกรรมที่ 1-5 (เพิ่ม/แก้ไขได้ใน Admin CMS)',
    quarter ENUM('Q1','Q2','Q3','Q4') NOT NULL,
    item_name VARCHAR(200) NOT NULL,
    unit_qty DECIMAL(8,2) NOT NULL DEFAULT 1.00,
    unit_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    unit_label VARCHAR(40) NULL COMMENT 'เช่น ชุด, ตัวอย่าง, ครั้ง, เดือน, เล่ม',
    planned_amount DECIMAL(10,2) NOT NULL COMMENT 'งบประมาณแผน (ใช้เป็นตัวหาร SROI แบบไดนามิก)',
    disbursed_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    disburse_date DATE NULL,
    voucher_ref VARCHAR(60) NULL,
    status ENUM('planned','in_progress','disbursed') NOT NULL DEFAULT 'planned',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    deleted_at DATETIME NULL,
    updated_by INT UNSIGNED NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_budget_act_q_active (activity_no, quarter, is_active, deleted_at),
    CONSTRAINT fk_budget_user FOREIGN KEY (updated_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- 33. บันทึกการตรวจสอบย้อนกลับของระบบ (Security, CMS CRUD & PDPA Audit Log)
CREATE TABLE audit_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    actor_id INT UNSIGNED NULL,
    action VARCHAR(60) NOT NULL,
    target_table VARCHAR(60) NOT NULL,
    target_id VARCHAR(60) NULL,
    ip_address VARCHAR(45) NULL,
    meta_json JSON NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_audit_actor_time (actor_id, created_at),
    INDEX idx_audit_target (target_table, target_id)
) ENGINE=InnoDB;
```

#### ข้อมูลตั้งต้นตาราง `budget_tracking` (ฐานปรับปรุงใหม่ 280,000 บาท — แก้ไข/เพิ่ม/ปิดรายการได้ใน Admin CMS)

| รหัสรายการ (`line_code`) | กิจกรรม | ไตรมาส | รายการงบประมาณ (ราคาต่อหน่วยจำนวนเต็ม) | งบประมาณแผน (`planned_amount`) |
| :--- | :---: | :---: | :--- | ---: |
| `ACT1-Q1-DEV` | 1 | Q1 | พัฒนาระบบเว็บแอปพลิเคชัน AI แนะนำปุ๋ยเฉพาะแปลง (1 ระบบ) | 15,000.00 |
| `ACT1-Q1-KIT` | 1 | Q1 | ชุดทดสอบดินภาคสนาม (Soil Test Kit) และอุปกรณ์ดิจิทัล | 25,000.00 |
| `ACT2-Q1-LAB` | 2 | Q1 | ค่าจ้างผู้ช่วยปฏิบัติการผลิตเชื้อ Bio-NPlus (1 คน × 4 เดือน × 6,250 บาท) | 25,000.00 |
| `ACT2-Q2-MED` | 2 | Q2 | อาหารเลี้ยงเชื้อ กากน้ำตาล บรรจุภัณฑ์ Bio-NPlus (300 ชุด × 150 บาท) | 45,000.00 |
| `ACT2-Q2-QC` | 2 | Q2 | วัสดุทดสอบควบคุมคุณภาพ (QC) (20 ตัวอย่าง × 500 บาท) | 10,000.00 |
| `ACT3-Q2-RA1` | 3 | Q2 | ค่าตอบแทนผู้ช่วยวิจัย RA (งวด Q2: 2 คน × 3 เดือน × 4,500 บาท) | 27,000.00 |
| `ACT3-Q2-TRP1` | 3 | Q2 | ค่าเดินทางลงพื้นที่ติดตามแปลง RCBD (รอบ Q2: 4 ครั้ง × 2,000 บาท) | 8,000.00 |
| `ACT3-Q3-RA2` | 3 | Q3 | ค่าตอบแทนผู้ช่วยวิจัย RA (งวด Q3: 2 คน × 1 เดือน × 4,500 บาท) | 9,000.00 |
| `ACT3-Q3-LAB` | 3 | Q3 | ค่าวิเคราะห์ตัวอย่างดินและใบ (48 ตัวอย่าง × 400 บาท) | 19,200.00 |
| `ACT3-Q3-TRP2` | 3 | Q3 | ค่าเดินทางลงพื้นที่ติดตามแปลง RCBD (รอบ Q3: 3 ครั้ง × 2,000 บาท) | 6,000.00 |
| `ACT3-Q3-MAT` | 3 | Q3 | วัสดุแปลงทดลอง ป้ายต้นทุเรียน และอุปกรณ์เก็บตัวอย่าง | 800.00 |
| `ACT4-Q3-LNC` | 4 | Q3 | ค่าอาหารกลางวันอบรมเกษตรกร 2 รุ่น (60 ราย) | 7,200.00 |
| `ACT4-Q3-SNK` | 4 | Q3 | ค่าอาหารว่างและเครื่องดื่มอบรมเกษตรกร 2 รุ่น | 4,200.00 |
| `ACT4-Q3-SPK` | 4 | Q3 | ค่าตอบแทนวิทยากร 2 ท่าน (12 ชั่วโมง) | 14,400.00 |
| `ACT4-Q3-KIT` | 4 | Q3 | ชุดฝึกปฏิบัติและอุปกรณ์เริ่มต้นสำหรับเกษตรกร (60 ชุด × 500 บาท) | 30,000.00 |
| `ACT4-Q3-MAN` | 4 | Q3 | จัดพิมพ์คู่มือเกษตรกรพร้อม QR เชื่อมต่อระบบ (100 เล่ม) | 6,200.00 |
| `ACT5-Q4-EVA` | 5 | Q4 | วิเคราะห์ประเมินผล GVH และ SROI ระดับชุมชน | 12,000.00 |
| `ACT5-Q4-RPT` | 5 | Q4 | จัดทำรายงานฉบับสมบูรณ์และเผยแพร่ผลงานวิชาการ | 11,000.00 |
| `ACT5-Q4-TRP` | 5 | Q4 | ค่าเดินทางลงพื้นที่ติดตามหลังสิ้นสุดกิจกรรม (2 ครั้ง × 2,500 บาท) | 5,000.00 |
| **รวมทั้งสิ้น** | **5 กิจกรรม** | **Q1–Q4** | **Act1: 40k \| Act2: 80k \| Act3: 70k \| Act4: 62k \| Act5: 28k**<br>**Q1: 65,000 \| Q2: 90,000 \| Q3: 97,000 \| Q4: 28,000** | **280,000.00** |

---

## 3. สัญญา REST API และการออกแบบความปลอดภัย / PDPA / RBAC

### 3.1 มาตรฐาน REST API (`/api/v1`)
- **Format:** `application/json; charset=utf-8` (รองรับ `multipart/form-data` สำหรับอัปโหลดสื่อ PR ภาพใบเสร็จ และภาพภาคสนาม)
- **Standard Response Envelope:**
  ```json
  {
    "success": true,
    "data": {},
    "meta": { "page": 1, "per_page": 20, "total": 60, "server_time": "2027-02-15T09:30:00+07:00" },
    "error": null
  }
  ```
- **Offline Sync Header:** ทุก `POST`/`PUT` จาก PWA ต้องแนบ `X-Idempotency-Key: <client_uuid>`

### 3.2 รายการ API Endpoints หลัก

| หมวดหมู่ | Method & Endpoint | หน้าที่หลักและข้อมูลที่แลกเปลี่ยน |
| :--- | :--- | :--- |
| **Auth & PDPA** | `POST /api/v1/auth/login` | ล็อกอินด้วย Username + Password (เจ้าหน้าที่/นศ./ผู้บริหาร) |
| | `POST /api/v1/auth/pin-login` | ล็อกอินด้วยเบอร์โทรศัพท์ + PIN 6 หลัก (เกษตรกร/วิสาหกิจ) |
| | `POST /api/v1/auth/pdpa-consent` | บันทึกการยินยอม PDPA ของผู้ใช้งาน |
| **Admin CMS (Master Data)** | `GET/PUT /api/v1/admin/settings` | แก้ไขข้อมูลโครงการและเป้าหมาย KPI แบบไดนามิก (`project_settings`) |
| | `GET/POST/PUT/DELETE /api/v1/admin/communities` | CRUD + Soft-Delete ชุมชนและภาคี MOU (`communities`) |
| | `GET/POST/PUT/DELETE /api/v1/admin/target-groups` | CRUD + Soft-Delete กลุ่มเป้าหมายและกฎตัดซ้ำ (`target_groups`) |
| | `GET/POST/PUT/DELETE /api/v1/admin/budget-lines` | CRUD + Soft-Delete รายการงบประมาณรายกิจกรรม/ไตรมาส (`budget_tracking`) |
| **Team Profiles (LEQs)** | `GET /api/v1/public/team` | แสดงทำเนียบคณะทำงาน LEQs 6 ท่าน (เรียงตาม `display_order`) บนหน้า Public PR Portal |
| | `GET/POST/PUT/DELETE /api/v1/admin/team` | CRUD + Soft-Delete โปรไฟล์คณะทำงานและเชื่อม RBAC Role (`team_profiles`) |
| | `POST /api/v1/admin/team/import-leqs` | นำเข้า/ซิงก์ข้อมูลและภาพจาก `LOQs-xAI2027/data/team_profiles.json` เข้าฐานข้อมูล |
| **Public PR & Registration** | `GET /api/v1/public/announcements` | ดึงข่าวสาร ปฏิทินกิจกรรม และแกลเลอรีภาพสำหรับหน้าประชาสัมพันธ์สาธารณะ |
| | `POST/PUT/DELETE /api/v1/admin/announcements` | จัดการข่าวสาร อัปโหลดแบนเนอร์/โปสเตอร์/ภาพ และสร้าง QR แชร์ (`pr_announcements`, `media_gallery`) |
| | `GET /api/v1/public/activities` | แสดงรายการกิจกรรมที่เปิดรับสมัครออนไลน์พร้อมจำนวนที่นั่งคงเหลือ |
| | `POST /api/v1/activities/{id}/register` | สมัครออนไลน์พร้อมตรวจตัดซ้ำ (`dedup_key`), จัดคิว Waitlist และออก `qr_ticket_token` |
| | `PATCH /api/v1/admin/registrations/{id}/status` | อนุมัติ/ปฏิเสธ/เลื่อนคิวสำรองผู้สมัคร และซิงก์เข้า `training_enrollments` |
| **Field Ops & Dynamic Forms** | `GET/POST/PUT /api/v1/field-events` | สร้างและบริหารนัดหมายลงพื้นที่จัดกิจกรรมพร้อม Geofence/QR (`field_events`) |
| | `POST /api/v1/field-events/{id}/checkin` | เช็คอินภาคสนามด้วย QR e-Ticket หรือ GPS (`field_checkins`, รองรับออฟไลน์) |
| | `GET/POST/PUT/DELETE /api/v1/admin/forms` | สร้าง/แก้ไขแม่แบบฟอร์มเก็บข้อมูลภาคสนามไดนามิก (`dynamic_form_templates`) |
| | `POST/GET /api/v1/forms/{id}/submissions` | ส่งและเรียกดูข้อมูลภาคสนามจากฟอร์มไดนามิก (`dynamic_form_submissions`) |
| **Offline Sync** | `POST /api/v1/sync/batch` | ซิงก์คิวข้อมูลออฟไลน์ทั้งหมด (Plots, Soil, Logs, RCBD, SE Tools, Check-ins, Dynamic Forms) |
| **Act 1: AI & Plots** | `GET/POST /api/v1/plots` | จัดการข้อมูลแปลงทุเรียนเฉพาะแปลงและค่าฐานปุ๋ยเคมีเดิม |
| | `POST /api/v1/plots/{id}/soil-analyses` | บันทึกค่า N, P, K, OM, pH จาก Soil Kit หรือห้องแล็บ |
| | `POST /api/v1/ai/recommend` | เรียก Python AI Engine คำนวณสูตรปุ๋ยลด N $\ge 25\%$ + อัตรา Bio-NPlus |
| | `GET/POST /api/v1/plots/{id}/fertilizer-logs` | บันทึกการซื้อ/ใส่ปุ๋ย พร้อมอัปโหลดภาพใบเสร็จเพื่อยืนยัน SROI |
| **Act 2: Bio-NPlus** | `GET/POST /api/v1/bionplus/batches` | สร้างรุ่นผลิต Bio-NPlus (300 ชุดแล็บ / $\ge 3$ รุ่นวิสาหกิจ) และออก QR Token |
| | `POST /api/v1/bionplus/batches/{id}/qc` | บันทึกผล QC (CFU/mL, Ammonium, Purity, Shelf-life) และเปลี่ยนสถานะอัตโนมัติ |
| | `GET /api/v1/public/qr/{qr_token}` | หน้าตรวจสอบย้อนกลับรุ่นผลิตและผล QC แบบสาธารณะเมื่อเกษตรกรสแกน QR |
| **Act 3: RCBD** | `GET/POST /api/v1/rcbd/trials/{id}/measurements` | บันทึกข้อมูลรายต้น (T1–T4) รอบ W0, W4, W8, W12, W16 |
| | `POST /api/v1/rcbd/trials/{id}/run-anova` | สั่ง Python Engine คำนวณ RCBD ANOVA + DMRT ข้ามชุมชนที่มีใน DB |
| **Act 4: Training & SE** | `POST /api/v1/training/assessments` | ส่งคำตอบ Pre/Post-test ตรวจคะแนนอัตโนมัติ (เกณฑ์ผ่าน BCG $\ge 85\%$) |
| | `GET/POST /api/v1/social-engineer/records` | บันทึกเครื่องมือวิศวกรสังคม 4 ชนิด ผูกรหัสวิชา `4103701`/`4104601`/`4014973` |
| **Act 5: Dynamic Analytics** | `GET/POST /api/v1/impact/gvh` | บันทึกและสรุปผล GVH (Pre vs Post $\ge 15\%$) กรองตามชุมชน/กลุ่มเป้าหมาย |
| | `POST /api/v1/impact/sroi/compute` | คำนวณ SROI ($\ge 1.5\times$) โดยดึงตัวหารสดจาก `SUM(budget_tracking.planned_amount)` |
| | `GET /api/v1/analytics/dynamic` | แดชบอร์ดวิเคราะห์ไดนามิก (RCBD, Pre/Post Paired t-test, GVH, SROI, Budget Burn) |
| | `GET /api/v1/analytics/export` | ส่งออกรายงานสรุปและตารางข้อมูลเป็นไฟล์ `xlsx`, `csv`, หรือ `pdf` |

### 3.3 ตารางสิทธิ์การเข้าถึงตามบทบาท (RBAC Permission Matrix — 6 User Roles)

| โมดูล / ทรัพยากร | `pi_admin` (PI/Co-PI) | `researcher` (RA/Lab) | `social_engineer` (นศ. 12 คน) | `enterprise_lead` (วิสาหกิจฯ) | `farmer` (เกษตรกร 60 ราย) | `executive_mou` (ผู้บริหาร/MOU) |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: |
| Admin CMS: Settings, Communities, Target Groups, Budget 280k | CRUD + Soft-Delete | R | - | - | - | R (Summary) |
| Admin CMS: Team Profiles (LEQs 6 ท่าน & JSON Import) | CRUD + Sync JSON | R / U (โปรไฟล์ตน) | R (Public) | R (Public) | R (Public) | R (Public) |
| Public PR, News, Media Gallery & Activity Calendar | CRUD | C/R/U (Draft/Media) | C/R (อัปโหลดภาพ) | R | R (Public) | R (Public) |
| Online Registration, Waitlist & QR e-Ticket Approval | CRUD + Approve | R + Approve | R + Check-in | R / Self-Reg | Self-Reg / e-Ticket | R (Summary) |
| Field Events, GPS/QR Check-in & Dynamic Form Builder | CRUD (Builder+Data) | C/R/U (Events+Data) | C/R (Check-in+Submit) | C/R (Check-in+Submit) | Check-in / Submit | R (Aggregated) |
| แปลงทุเรียน AI แนะนำปุ๋ย & ใบเสร็จปุ๋ย SROI | CRUD + Verify | R + Verify | C/R (ช่วยบันทึก) | CRUD (แปลงตน/สมาชิก) | CRUD (แปลงตนเอง) | R (Aggregated) |
| Bio-NPlus Lab (300 ชุด) & วิสาหกิจ ($\ge 3$ รุ่น) & QC | CRUD | CRUD (Lab + QC) | R | CRUD (รุ่นวิสาหกิจ) | R (ผ่าน QR) | R (Summary) |
| แปลงทดลอง RCBD, ANOVA/DMRT & เครื่องมือ SE 4 ชนิด | CRUD + Run + Verify | CRUD + Run | CRUD (SE ของตน) / C (RCBD) | R (สรุป) | R (สรุป) | R (Summary) |
| อบรม 2 รุ่น, Pre/Post-test, GVH, SROI & Export Excel/PDF | CRUD + Compute + Export | C/R + Export | C/R (ช่วยเก็บข้อมูล) | Submit (ของตน) | Submit (ของตน) | R + Export (Aggregated) |

### 3.4 มาตรการความปลอดภัยและ PDPA (พ.ร.บ. คุ้มครองข้อมูลส่วนบุคคล พ.ศ. 2562)
1. **Authentication & Brute-Force Protection:** รหัสผ่านและ PIN 6 หลักแฮชด้วย `password_hash(..., PASSWORD_BCRYPT)` จำกัดการเดา PIN ไม่เกิน 5 ครั้งภายใน 15 นาที (Rate Limit) และออก Session/JWT ผ่าน Cookie แบบ `HttpOnly; Secure; SameSite=Lax` พร้อม CSRF Token
2. **SQL Injection, XSS & CMS Sanitization:** ใช้ **PDO Prepared Statements** (`ATTR_EMULATE_PREPARES => false`) ทุกคำสั่ง SQL, ทำ HTML Sanitization บนเนื้อหา `pr_announcements.body_html` (HTMLPurifier) และตั้งค่า Content Security Policy (`CSP`)
3. **File Upload Hardening:** ตรวจสอบ MIME Type จริงด้วย `finfo_file()`, จำกัดขนาดภาพอัปโหลดภาคสนามไม่เกิน 350 KB (แบนเนอร์ PR ไม่เกิน 2 MB), เปลี่ยนชื่อไฟล์เป็น UUID และปิดการรัน PHP ในโฟลเดอร์ `storage/uploads/`
4. **PDPA Compliance & Soft-Delete Governance:**
   - แสดงแบบฟอร์มความยินยอม (Explicit Consent) ทั้งในการเข้าใช้งานครั้งแรกและการสมัครกิจกรรมออนไลน์ (`activity_registrations.pdpa_consent_accepted`)
   - **Data Minimization & Anonymization:** หน้า Dashboard สำหรับ `executive_mou`, หน้า PR สาธารณะ และการส่งออกรายงานสำหรับภายนอกจะแสดงเฉพาะค่าสถิติรวม (Aggregated Data) และปิดบัง PII รายบุคคล
   - **Soft-Delete Protection:** การลบชุมชน กลุ่มเป้าหมาย หรือรายการงบประมาณใน Admin CMS จะทำ Soft-Delete (`is_active = 0`, `deleted_at = NOW()`) พร้อมบันทึกใน `audit_logs` เพื่อรักษาความสมบูรณ์ของข้อมูลอ้างอิงย้อนหลัง

---

## 4. โครงสร้างไดเรกทอรีโครงการและแผนการติดตั้งใช้งาน

### 4.1 โครงสร้างไดเรกทอรี (`/Applications/XAMPP/xamppfiles/htdocs/AcadServ2027`)

```text
/Applications/XAMPP/xamppfiles/htdocs/AcadServ2027/
├── MASTER_PLAN.md                       # แผนแม่บทฉบับสังเคราะห์ (Owned by @verifier)
├── docs/                                # เอกสารสถาปัตยกรรมและข้อกำหนดโครงการ
│   ├── 01-system-architecture-and-db.md # สถาปัตยกรรมระบบ ฐานข้อมูล 34 ตาราง API และความปลอดภัย
│   ├── 02-ai-engine-and-scientific-specs.md # อัลกอริทึม AI, QC Bio-NPlus, RCBD ANOVA, GVH/SROI ไดนามิก
│   └── 03-ux-modules-edtech-and-roadmap.md  # UX พอร์ทัล + Admin CMS + PR/Reg + คู่มือ QR + Roadmap
├── public/                              # Webroot (Apache DocumentRoot)
│   ├── index.php                        # Front Controller & API Entry Point
│   ├── manifest.json                    # PWA Web App Manifest
│   ├── sw.js                            # Service Worker (Offline Cache & Sync)
│   ├── assets/                          # CSS (Tailwind build), JS (Alpine/Chart.js), Icons, images/team/ (ซิงก์จาก LOQs-xAI2027)
│   ├── pr/                              # Public PR Portal, News, Calendar & Online Registration
│   └── qr/                              # Public QR Landing (e-Ticket, Bio-NPlus Batch, Farmer Manual)
├── app/                                 # PHP 8.2+ Application Source (PSR-4)
│   ├── Config/                          # database.php, security.php, env loader
│   ├── Middleware/                      # AuthMiddleware, RbacMiddleware, RateLimiter, PdpaGuard
│   ├── Controllers/                     # Auth, AdminCms, TeamProfile, PrMedia, Registration, FieldOps, FormBuilder,
│   │                                    # Plot, Ai, BioNPlus, Rcbd, Training, SeTool, Impact, Export
│   ├── Services/                        # OfflineSyncService, PythonBridgeService, QrService, ExportService
│   └── Models/                          # PDO Repository Classes (Soft-Delete aware)
├── analytics_py/                        # Python 3.11+ Scientific & AI Microservice
│   ├── main.py                          # FastAPI Server (127.0.0.1:8001)
│   ├── cli_runner.py                    # CLI JSON Fallback สำหรับ XAMPP
│   ├── ai_nutrient.py                   # Hybrid Rule+ML Nutrient Recommendation Engine
│   ├── rcbd_stats.py                    # Multi-Community RCBD ANOVA + DMRT + Pre/Post Paired t-test
│   ├── impact_eval.py                   # Dynamic GVH (>=15%) & SROI (>=1.5x, Live DB Budget)
│   ├── requirements.txt                 # fastapi, uvicorn, numpy, scipy, pandas, statsmodels, openpyxl
│   └── tests/                           # Scientific Falsifiers & Unit Tests
├── database/
│   ├── migrations/                      # 001_init_schema.sql, 002_dynamic_cms_tables.sql
│   └── seeds/                           # 001_settings_communities_budget_280k.sql, 002_demo_users.sql
├── storage/                             # Writable Non-Executable Storage (.htaccess deny PHP)
│   ├── uploads/                         # pr_media/, receipts/, leaf_photos/, checkins/, lab_reports/
│   ├── exports/                         # Temporary Excel/CSV/PDF generated reports
│   ├── logs/                            # app.log, sync.log, python_bridge.log
│   └── backups/                         # Automated mysqldump archives
├── .env.example                         # Environment Variables Template
└── README.md                            # Quick Start สำหรับ XAMPP และ Production
```

### 4.2 แผนการติดตั้งใช้งาน (Deployment Plan)

#### ระยะที่ 1: สภาพแวดล้อมพัฒนาและทดสอบภาคสนาม (Local XAMPP Staging)
1. **Database Setup:** เปิด XAMPP (Apache + MySQL/MariaDB), สร้างฐานข้อมูล `acadserv2027` และรัน Migration (`001_init_schema.sql`, `002_dynamic_cms_tables.sql`) ตามด้วย Seed ฐานข้อมูลตั้งต้นงบ **280,000 บาท** (`001_settings_communities_budget_280k.sql`)
2. **PHP Config:** ตั้งค่า `.env` (DB credentials, `JWT_SECRET`, `PYTHON_MODE=cli` หรือ `http`) และเปิดใช้งาน PHP Extensions (`pdo_mysql`, `mbstring`, `gd`, `fileinfo`, `json`, `zip`)
3. **Python Analytics Setup:** สร้าง Virtual Environment ใน `analytics_py/.venv`, ติดตั้ง `pip install -r requirements.txt` และรัน `pytest` ตรวจสอบ Falsifiers รวมถึงการคำนวณ SROI แบบดึงงบประมาณสดจากฐานข้อมูล

#### ระยะที่ 2: เครื่องแม่ข่ายใช้งานจริง (RBRU Production Server)
1. **HTTPS & Domain (บังคับสำหรับ PWA & PR Portal):** ติดตั้งภายใต้โดเมนย่อย `https://acadserv2027.rbru.ac.th` พร้อม SSL/TLS (HTTPS) เพื่อให้ Service Worker, กล้องสแกน QR e-Ticket/ใบเสร็จ และ GPS Check-in ทำงานได้เต็มประสิทธิภาพ
2. **Web & App Tier:** รัน Apache/Nginx + PHP-FPM 8.2+ โดยชี้ DocumentRoot ไปที่ `/public` เท่านั้น เพื่อป้องกันการเข้าถึง `.env`, `app/` และ `storage/` โดยตรง
3. **Python Microservice Daemon:** รัน `uvicorn main:app --host 127.0.0.1 --port 8001 --workers 2` ภายใต้ `systemd` (Auto-restart on crash) และไม่เปิดพอร์ต 8001 ออกสู่ภายนอก
4. **Backup & Monitoring:** ตั้งค่า Cron Job สำรองฐานข้อมูล `mysqldump` ทุกวันเวลา 02:00 น. เก็บย้อนหลัง 30 วัน พร้อมสำรองโฟลเดอร์ `storage/uploads/` ทุกสัปดาห์เพื่อรักษาหลักฐานใบเสร็จ SROI สื่อประชาสัมพันธ์ และผลแล็บจนกว่าจะปิดโครงการและส่งรายงานฉบับสมบูรณ์ภายในวันที่ 6 สิงหาคม 2570
