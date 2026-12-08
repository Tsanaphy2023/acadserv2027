# AcadServ2027 — ระบบสารสนเทศบริการวิชาการ มรภ.รำไพพรรณี ประจำปีงบประมาณ พ.ศ. 2570
**RBRU Academic Service Digital Ecosystem (FY 2570 — RBRU Bio-NPlus × AI Site-Specific Nutrient Management)**

> **โครงการ:** โครงการส่งเสริมการลดการใช้ปุ๋ยเคมีในสวนทุเรียนด้วยปุ๋ยชีวภาพจากแบคทีเรียตรึงไนโตรเจนอิสระสายพันธุ์ท้องถิ่น (`RBRU Bio-NPlus`: *Pseudomonas vlassakiae* `PND2-3` + *Alcaligenes nematophilus* `SND3-3`) ร่วมกับระบบแนะนำการจัดการธาตุอาหารเฉพาะแปลงด้วยปัญญาประดิษฐ์ เพื่อยกระดับเศรษฐกิจชุมชนชาวสวนผลไม้  
> **คณะทำงาน:** คณาจารย์ทีม **LEQs** 6 ท่าน (นำโดย ผศ.ดร.จิรภัทร จันทมาลี หัวหน้าโครงการ และ ผศ.ดร.ชีวะ ทัศนา ผู้ร่วมรับผิดชอบ) + นักศึกษาวิศวกรสังคม 12 คน (3 รายวิชา: `4103701`, `4104601`, `4014973`)  
> **ระยะเวลา:** 25 พฤศจิกายน 2569 – 6 สิงหาคม 2570 | **งบประมาณฐานไดนามิก (Admin CMS):** **280,000 บาท** (`Q1: 65,000` | `Q2: 90,000` | `Q3: 97,000` | `Q4: 28,000`)

---

## 1. เริ่มต้นใช้งานอย่างรวดเร็ว (Quick Start)

### วิธีที่ 1: รันทันทีผ่าน PHP Built-in Server (SQLite3 Auto-Bootstrap — ไม่ต้องเปิด MySQL)
ระบบรองรับ **Dual-Engine Database** หาก MariaDB/MySQL ยังไม่ได้เปิดทำงาน ระบบจะสร้างและ Seed ฐานข้อมูล SQLite3 ที่ `storage/acadserv2027.sqlite` ให้อัตโนมัติในการเรียกครั้งแรก:

```bash
cd /Applications/XAMPP/xamppfiles/htdocs/AcadServ2027
/Applications/XAMPP/xamppfiles/bin/php -S 127.0.0.1:8088 -t public public/router.php
```
เปิดเบราว์เซอร์ไปที่ **`http://127.0.0.1:8088/`**

### วิธีที่ 2: ใช้งานผ่าน XAMPP Apache + MariaDB / MySQL (Production-Ready)
1. เปิด **Apache** และ **MySQL/MariaDB** ใน XAMPP Control Panel
2. นำเข้าโครงสร้างฐานข้อมูล 34 ตารางและข้อมูลตั้งต้น (MariaDB 10.4+ / `utf8mb4_unicode_ci`):
   ```bash
   /Applications/XAMPP/xamppfiles/bin/mysql -u root < database/schema_mysql.sql
   /Applications/XAMPP/xamppfiles/bin/mysql -u root acadserv2027 < database/seed_mysql.sql
   ```
3. เปิดเบราว์เซอร์ไปที่ **`http://localhost/AcadServ2027/public/`**

---

## 2. บัญชีสาธิตทั้ง 5 บทบาท (Demo Accounts — 6-Digit PIN Auth)

| บทบาท (RBAC Role) | ชื่อผู้ใช้ (`username`) | เบอร์โทร (`phone`) | รหัส PIN 6 หลัก | สิทธิ์การใช้งานหลัก |
| :--- | :--- | :--- | :---: | :--- |
| **`pi_admin`** (PI) | `jirapat` | `0837861113` | **`257001`** | สิทธิ์เต็มทุกโมดูล, Admin CMS CRUD, QC Bio-NPlus, ANOVA/DMRT, GVH/SROI |
| **`pi_admin`** (Co-PI) | `chewa` | `0937422654` | **`257002`** | สิทธิ์เต็มทุกโมดูล, Admin CMS CRUD, AI Engine, Analytics & Export |
| **`social_engineer`** | `se01` | `0800000001` | **`257011`** | เครื่องมือวิศวกรสังคม 4 ชนิด, Field Check-in, Dynamic Survey, บันทึก RCBD/Training |
| **`farmer`** | `farmer01` | `0811111111` | **`123456`** | แอปเกษตรกร PWA, คำนวณสูตรปุ๋ย AI ลด N $\ge 25\%$, สมุดปุ๋ย/ถ่ายใบเสร็จ $\le 350\text{ KB}$ |
| **`executive_mou`** | `mou_exec` | `0899999999` | **`257099`** | ดู Executive Impact Dashboard & Scorecard (Read-Only, PDPA PII-Masked, บล็อก Write 403) |

---

## 3. โมดูลและหน้าเว็บทั้งหมด (10 Pages & Portals — Offline-First PWA)

| หน้าเว็บ (`public/`) | บทบาท / ความสามารถหลัก |
| :--- | :--- |
| [`index.html`](./public/index.html) | **Public PR & LEQs Team Portal:** ข่าวประชาสัมพันธ์, ปฏิทินกิจกรรม, งบ 280,000 บ. สดรายไตรมาส, ทำเนียบคณะทำงาน LEQs 6 ท่านพร้อม Modal |
| [`register.html`](./public/register.html) | **Online Registration & QR e-Ticket:** ลงทะเบียนออนไลน์พร้อมตรวจกันนับซ้ำ 15 ครัวเรือนวิสาหกิจและออกตั๋ว SVG QR |
| [`farmer.html`](./public/farmer.html) | **Farmer Mobile Web App:** สูตรปุ๋ย AI Hybrid Rule+ML (ลด N $\ge 25\%$, ต้นทุน $\ge 20\%$, 6 ระยะ `S1–S6`), สมุดปุ๋ยและบีบอัดใบเสร็จ $\le 350\text{ KB}$ |
| [`social.html`](./public/social.html) | **Social Engineer Field Portal:** 4 เครื่องมือวิศวกรสังคม (`fa_prathan`, `nalika_chiwit`, `timeline_phattana`, `phaenthi_khon`), 3 รายวิชา, GPS & Offline Queue |
| [`bionplus.html`](./public/bionplus.html) | **Bio-NPlus Lab & Enterprise QC Portal:** ติดตาม 300 ชุด Lab / $\ge 3$ รุ่นวิสาหกิจ / 20 QC, บังคับ **F4 QC Gate (HTTP 422)**, ปลดล็อกป้าย QR เฉพาะรุ่น `passed` |
| [`field-ops.html`](./public/field-ops.html) | **Field Ops & Dynamic Survey Builder:** กิจกรรมลงพื้นที่, GPS/QR Check-in, สร้างแบบสอบถามไดนามิก (`schema_json`) และเก็บข้อมูลภาคสนาม |
| [`rcbd.html`](./public/rcbd.html) | **Researcher RCBD Cockpit:** แปลงทดลอง 2 พื้นที่ × 4 กรรมวิธี × 4 ซ้ำ × 16 สัปดาห์ (48 ตัวอย่าง), กราฟ SVG 16 สัปดาห์, Combined/Single-Site ANOVA & DMRT |
| [`training.html`](./public/training.html) | **Training LMS & e-Certificate:** อบรม 2 รุ่น (60 รายไม่นับซ้ำ), ข้อสอบ BCG 10 ข้อตรวจอัตโนมัติ, Paired $t$-test & Hake's $\langle g \rangle$, ใบประกาศ A4 พร้อม QR |
| [`manual.html`](./public/manual.html) | **Interactive Farmer Manual (Print-to-PDF):** คู่มือเกษตรกร 5 บท + QR Deep-Links (ต้นฉบับ XeLaTeX อยู่ที่ [`manual/rbru_bionplus_farmer_manual.tex`](./manual/rbru_bionplus_farmer_manual.tex)) |
| [`impact.html`](./public/impact.html) | **Executive Impact & Export Center:** GVH ($\ge 15\%$), Live-Budget SROI ($\ge 1.5\times$) + SHA-256 Hash, เสริม IPCC Tier 1 $\text{CO}_2\text{e}$, **10 CSV Exports** และพิมพ์รายงาน A4 |
| [`admin.html`](./public/admin.html) | **Admin Back-Office CMS:** CRUD + Soft-Delete ข้อมูลหลัก, ชุมชน, กลุ่มเป้าหมาย, ทีม LEQs (+ 1-Click JSON Sync), งบ 280,000 บ. ไดนามิก, PR/กิจกรรม และผู้ใช้ |

---

## 4. สถาปัตยกรรมและชุดคำสั่งตรวจสอบคุณภาพ (Architecture & QA Commands)

- **Backend:** PHP 8.2+ PSR-4 (`app/Core/`, `app/Controllers/`, `public/api/index.php`) รองรับทั้ง `/api/v1/*` และ `api/index.php?route=/v1/*`
- **Database:** 34 ตาราง 3NF (`database/schema_mysql.sql`, `database/schema_sqlite.sql`) พร้อม Dual-Engine Auto-Fallback และ Soft-Delete (`is_active`, `deleted_at`)
- **Scientific Engine:** Pure-Python 3 stdlib (`analytics_py/`: `nutrient_engine.py`, `bionplus_qc.py`, `stats_engine.py`, `impact_engine.py`, `cli.py`) — Zero third-party dependencies
- **10 UTF-8 BOM CSV Exports:** `GET /api/index.php?route=/v1/analytics/summary&format=csv&dataset=<name>` โดย `<name>` คือ `budget`, `registrations`, `fertilizer_logs`, `bionplus`, `checkins`, `form_submissions`, `rcbd`, `training`, `gvh`, `sroi`

```bash
# 1. ทดสอบ Python Scientific Falsifiers F1–F7 + Sprint 2–5 CLI (13/13 PASS)
python3 -m unittest discover -s analytics_py/tests -v

# 2. ตรวจไวยากรณ์ PHP ทั้งหมด (17/17 PASS)
for f in app/Core/*.php app/Controllers/*.php public/api/*.php public/router.php; do /Applications/XAMPP/xamppfiles/bin/php -l "$f"; done

# 3. ตรวจไวยากรณ์ JavaScript & Service Worker ทั้งหมด (12/12 PASS)
for f in public/sw.js public/js/*.js; do node --check "$f"; done
```

---

## 5. เอกสารแบบพิมพ์เขียวฉบับสมบูรณ์ (Project Blueprints)

- [MASTER_PLAN.md](./MASTER_PLAN.md) — แผนแม่บทฉบับสังเคราะห์ (Rev. 3 Verified)
- [docs/01-system-architecture-and-db.md](./docs/01-system-architecture-and-db.md) — สถาปัตยกรรมระบบ ฐานข้อมูล 34 ตาราง 3NF, REST API, RBAC และ PDPA
- [docs/02-ai-engine-and-scientific-specs.md](./docs/02-ai-engine-and-scientific-specs.md) — เอนจิน AI, เกณฑ์ QC Bio-NPlus, Combined RCBD ANOVA/DMRT, GVH/SROI, IPCC Tier 1 และ Falsifiers F1–F7
- [docs/03-ux-modules-edtech-and-roadmap.md](./docs/03-ux-modules-edtech-and-roadmap.md) — UX/UI ทุกพอร์ทัล, Admin CMS, คู่มือเกษตรกร และแผน Sprint 1–5
