# แผนแม่บทการพัฒนาระบบนิเวศดิจิทัลบริการวิชาการ มรภ.รำไพพรรณี ประจำปีงบประมาณ พ.ศ. 2570 (`AcadServ2027`)
## Master Plan & Independent Compliance Verification Blueprint (Rev. 3 — LEQs Team, Dynamic Admin CMS & 280,000 THB Baseline)

> **ชื่อโครงการ:** โครงการส่งเสริมการลดการใช้ปุ๋ยเคมีในสวนทุเรียนด้วยปุ๋ยชีวภาพจากแบคทีเรียตรึงไนโตรเจนอิสระสายพันธุ์ท้องถิ่นร่วมกับระบบแนะนำการจัดการธาตุอาหารเฉพาะแปลงด้วยปัญญาประดิษฐ์ เพื่อยกระดับเศรษฐกิจชุมชนชาวสวนผลไม้  
> **หน่วยงานรับผิดชอบ:** มหาวิทยาลัยราชภัฏรำไพพรรณี (โครงการพัฒนาท้องถิ่น ประจำปีงบประมาณ พ.ศ. 2570)  
> **คณะทำงานโครงการ (LEQs Multidisciplinary Team):** คณาจารย์ทีม LEQs จำนวน **6 ท่าน** (นำโดยหัวหน้าโครงการ ผศ.ดร.จิรภัทร จันทมาลี และ ผศ.ดร.ชีวะ ทัศนา ร่วมกับ รศ.ดร.นันทพร มูลรังษี, ผศ.ดร.ณมนรัก คำฉัตร, ผศ.อรรถกร คำฉัตร และ รศ.ดร.นิภัทร เปี่ยมอรุณ) + นักศึกษาวิศวกรสังคม **12 คน** (3 รายวิชา)  
> **ระยะเวลาดำเนินงาน:** 25 พฤศจิกายน 2569 – 6 สิงหาคม 2570 (เบิกจ่ายงบประมาณแล้วเสร็จภายใน 6 สิงหาคม 2570)  
> **งบประมาณฐานฉบับปรับปรุง (Dynamic ใน Admin CMS):** **280,000 บาท** *(ปรับลด 20,000 บาทจากแผนเดิม 300,000 บาท ด้วยราคาต่อหน่วยจำนวนเต็ม คง KPI เดิมครบทุกข้อ และเพิ่ม/แก้ไข/ปิดรายการงบประมาณได้แบบไดนามิกผ่านระบบหลังบ้านโดยไม่ Hardcode)* — **Q1: 65,000 | Q2: 90,000 | Q3: 97,000 | Q4: 28,000 บาท**  
> **สถานะแบบพิมพ์เขียว:** **ผ่านการตรวจสอบความถูกต้องและความสอดคล้องข้ามเอกสารครบถ้วน (Verified Rev. 3 — Ready for Sprint 1 Implementation)**

---

## 1. บทสรุปผู้บริหารและขอบเขตโครงการ (Executive Summary & Canonical Baseline)

ระบบ **`AcadServ2027`** ออกแบบขึ้นเป็น **แพลตฟอร์มบริการวิชาการครบวงจรแบบไดนามิก (End-to-End Dynamic Academic Service Lifecycle Platform)** สำหรับมหาวิทยาลัยราชภัฏรำไพพรรณี ไม่ฝังค่าคงที่ (No Hardcoding) ของชุมชน กลุ่มเป้าหมาย คณะทำงาน งบประมาณ หรือกิจกรรมไว้ในซอร์สโค้ด เพื่อให้สามารถจัดการข้อมูลหลักผ่าน **Admin Back-Office CMS** และต่อยอดใช้งานข้ามปีงบประมาณได้จริง โดยผสานความเชี่ยวชาญของ **คณะทำงานสหวิทยาการทีม LEQs (6 ท่าน)** เข้ากับเทคโนโลยีชีวภาพ **`RBRU Bio-NPlus`** (*Pseudomonas vlassakiae* `PND2-3` + *Alcaligenes nematophilus* `SND3-3`), ระบบแนะนำปุ๋ย AI เฉพาะแปลง, แปลงทดลอง RCBD 16 สัปดาห์, ระบบรับสมัคร-อบรม-คู่มือ QR/WebAR, และศูนย์วิเคราะห์ผลกระทบทางสังคม (GVH/SROI)

### 1.1 ข้อเท็จจริงหลักและขอบเขตตั้งต้นของโครงการ FY 2570 (Seed Baseline)
- **พื้นที่เป้าหมายและภาคี MOU (ตั้งต้น 2 ชุมชน — เพิ่ม/แก้ไข/ปิดใช้งานได้ใน Admin CMS):**
  1. **หมู่ 3 บ้านบ่อพลอย ต.บ่อพลอย อ.บ่อไร่ จ.ตราด** (ภาคี MOU: เทศบาลตำบลบ่อพลอย) — เกษตรกรเป้าหมาย **30 ราย** (รวมสมาชิก **กลุ่มวิสาหกิจชุมชนผู้ปลูกทุเรียนแปลงใหญ่คุณภาพส่งออก ต.บ่อพลอย จำนวน 15 ครัวเรือน โดยไม่นับซ้ำ**)
  2. **หมู่ 1 บ้านช้างข้าม ต.ช้างข้าม อ.นายายอาม จ.จันทบุรี** (ภาคี MOU: เทศบาลตำบลช้างข้าม) — เกษตรกรเป้าหมาย **30 ราย**
  - **รวมกลุ่มเป้าหมายสุทธิ:** เกษตรกรชาวสวนทุเรียน **60 ราย** (ป้องกันการนับซ้ำในฐานข้อมูลด้วย `target_groups.dedup_parent_group_id`, `users.is_enterprise_member`, และ `activity_registrations.dedup_key`)
- **การบูรณาการวิศวกรสังคมและการเรียนการสอน:** นักศึกษาวิศวกรสังคม **12 คน** (สาขาวิชาจุลชีววิทยา และฟิสิกส์/เกษตรดิจิทัล) บูรณาการ **3 รายวิชา** (`4103701` จุลชีววิทยาการเกษตร, `4104601` จุลชีววิทยาสิ่งแวดล้อม, `4014973` ฟิสิกส์และเทคโนโลยีเพื่อการเกษตร) ด้วย **4 เครื่องมือวิศวกรสังคม** (1. ฟ้าประทาน, 2. นาฬิกาชีวิต, 3. ไทม์ไลน์พัฒนาการ, 4. แผนที่คน/ภาคี)
- **ขอบเขตเชิงวิทยาศาสตร์ (Critical Scientific Boundary):** ภายในกรอบเวลา 8.5 เดือน (25 พ.ย. 2569 – 6 ส.ค. 2570) **ไม่มีตัวชี้วัด (KPI) ด้านผลผลิตหรือยอดขายทุเรียน** เนื่องจากทุเรียนเป็นไม้ยืนต้นที่ต้องใช้รอบการผลิตอย่างน้อย 1 ปีเต็ม การวัดผลจึงมุ่งเน้นหลักฐานเชิงประจักษ์ที่ตรวจสอบได้จริง ได้แก่ การลดไนโตรเจนเคมี ($\ge 25\%$), การลดต้นทุนปุ๋ยเคมีต่อไร่ ($\ge 20\%$), ผลทดลอง RCBD 16 สัปดาห์ (Available N, ประชากรแบคทีเรียตรึงไนโตรเจน, Leaf N ไร้ขาดไนโตรเจน), คะแนนทักษะ BCG ($\ge 85\%$), GVH ($\ge 15\%$), และ SROI ($\ge 1.5\times$) *(พร้อมตัวชี้วัดเสริมด้านการลดก๊าซ $\text{N}_2\text{O}$/คาร์บอนฟุตพริ้นท์ตาม IPCC Tier 1 เพื่อสนับสนุน SDG 13.3.1 โดยไม่รวมในตัวเศษ SROI หลัก)*
- **ความสอดคล้องเชิงยุทธศาสตร์:** BCG Economy Model (`P1.1`), นโยบายอธิการบดี มรภ.รำไพพรรณี (*"รำไพพรรณี AI First"* หน้า 66, *"ผู้นำองค์ความรู้ด้านทุเรียนครบวงจร"* หน้า 70, *"มหาวิทยาลัยสีเขียวและเศรษฐกิจชีวภาพ BCG"* หน้า 72), และเป้าหมายการพัฒนาที่ยั่งยืน **SDGs 2, 12, 13, 15, และ 17**

---

## 2. คณะทำงานโครงการทีม LEQs (LEQs Project Team & Domain Governance)

เชื่อมโยงข้อมูลตั้งต้นจาก `/Applications/XAMPP/xamppfiles/htdocs/LOQs-xAI2027/data/team_profiles.json` และภาพถ่ายจาก `assets/images/team/` เข้าสู่ตาราง **`team_profiles`** พร้อมรองรับการจัดการ CRUD และปุ่ม Sync JSON 1 คลิกผ่าน Admin Back-Office CMS:

| ลำดับ | Slug | ชื่อ–สกุล | บทบาทในโครงการ `AcadServ2027` | LEQs Sphere / สาขาวิชา | สิทธิ์ RBAC | ไฟล์ภาพ / สีประจำตัว | ความรับผิดชอบหลักในระบบ |
| :---: | :--- | :--- | :--- | :--- | :---: | :---: | :--- |
| **1** | `jirapat` | **ผศ.ดร.จิรภัทร จันทมาลี** | หัวหน้าโครงการ (PI) | `PEDOSPHERE`<br/>สาขาวิชาจุลชีววิทยา | `pi_admin` | `speaker_jiraporn.png`<br/>`#f97316` | ปฐพีวิทยา, จุลชีววิทยาดิน, ผลิต/ควบคุมคุณภาพ `RBRU Bio-NPlus` (`PND2-3`+`SND3-3`) 300 ชุด + $\ge 3$ รุ่น และแปลง RCBD |
| **2** | `chewa` | **ผศ.ดร.ชีวะ ทัศนา** | ผู้ร่วมรับผิดชอบ & สถาปนิกเกษตรแม่นยำ/AI | `EDGE xAIoT`<br/>สาขาวิชาฟิสิกส์ | `pi_admin` | `speaker_chewa.png`<br/>`#10b981` | ระบบ AI แนะนำธาตุอาหารเฉพาะแปลง, Admin CMS, สถิติ ANOVA/DMRT, ประเมิน GVH/SROI และชุดทดสอบ F1–F7 |
| **3** | `nantaporn` | **รศ.ดร.นันทพร มูลรังษี** | หัวหน้าทีมวิจัย LEQs × xAI & ผู้เชี่ยวชาญเคมีวิเคราะห์ | `HYDROSPHERE`<br/>สาขาวิชาเคมีประยุกต์ | `researcher` | `speaker_nantaporn.png`<br/>`#f59e0b` | ตรวจวิเคราะห์ธาตุอาหารดิน/ใบ 48 ตัวอย่าง (N, P, K, OM, pH), ชุดทดสอบเชิงสีสมาร์ตโฟน และโปรโตคอลสอบเทียบเซนเซอร์ |
| **4** | `namonrak` | **ผศ.ดร.ณมนรัก คำฉัตร** | ผู้ร่วมวิจัยและวิทยากรด้านชีวมณฑล/พฤกษศาสตร์ | `BIOSPHERE`<br/>ภาควิชาชีววิทยา | `researcher` | `speaker_namonruk.png`<br/>`#ec4899` | ประเมินระยะพัฒนาการทุเรียน (`S1_RECOVERY`–`S6_MATURITY`), การแตกใบอ่อน (`leaf_flush_score`), อาการขาดธาตุอาหาร และนิเวศแปลงสวน |
| **5** | `atthakorn` | **ผศ.อรรถกร คำฉัตร** | ผู้ร่วมวิจัยและวิทยากรด้านสิ่งแวดล้อม & Climate Change | `CLIMATE & CARBON`<br/>สาขาวิชาวิทยาศาสตร์สิ่งแวดล้อม | `researcher` | `speaker_attaporn.png`<br/>`#06b6d4` | ประเมินผลกระทบสิ่งแวดล้อม (SDG 13/15), การลดก๊าซเรือนกระจก ($\text{N}_2\text{O}$) และเชื่อมโยงแนวทาง LESS/T-VER |
| **6** | `niphat` | **รศ.ดร.นิภัทร เปี่ยมอรุณ** | ผู้ร่วมวิจัยและวิทยากรด้านบรรยากาศ เคมีประยุกต์ & คาร์บอน | `ATMOSPHERE`<br/>สาขาวิชาเคมีประยุกต์ | `researcher` | `speaker_niphat.png`<br/>`#a855f7` | ประเมินคาร์บอนฟุตพริ้นท์จากการลดปุ๋ยไนโตรเจนเคมี (IPCC Tier 1) และสภาพอากาศจุลภาค/VPD ในแปลงสาธิต |

*(ร่วมปฏิบัติงานกับนักศึกษาวิศวกรสังคม 12 คน จากสาขาวิชาจุลชีววิทยาและสาขาวิชาฟิสิกส์/เกษตรดิจิทัล บูรณาการ 3 รายวิชา: `4103701`, `4104601`, `4014973`)*

---

## 3. สรุปผลการตรวจสอบความถูกต้องและความสอดคล้องข้ามเอกสาร (Independent Audit Summary — Rev. 3)

จากการตรวจสอบอิสระทั้ง 3 เอกสารแบบพิมพ์เขียว (`docs/01`, `docs/02`, `docs/03`) ครบทั้ง 3 รอบการปรับปรุง (Rev. 1 Schema Alignment, Rev. 2 Budget 280k + Dynamic Admin CMS, Rev. 3 LEQs 6-Faculty Team) ยืนยันผลการตรวจรับ **ผ่าน 100% ไร้ข้อขัดแย้งข้ามเอกสาร**:

1. **ความถูกต้องของงบประมาณปรับปรุง 280,000 บาท (Zero-Error Arithmetic):**
   - ผลรวมรายกิจกรรมตรงกันทุกเอกสาร: `Act 1 (40,000) + Act 2 (80,000) + Act 3 (70,000) + Act 4 (62,000) + Act 5 (28,000) = 280,000.00 บาท` (19 รายการย่อยใน `budget_tracking.planned_amount` ราคาต่อหน่วยจำนวนเต็มทุกบรรทัด)
   - ผลรวมรายไตรมาสตรงกันทุกเอกสาร: `Q1 (65,000) + Q2 (90,000) + Q3 (97,000) + Q4 (28,000) = 280,000.00 บาท`
   - ตัวหาร SROI อ่านค่าสดจาก `SUM(budget_tracking.planned_amount) WHERE is_active = 1 AND deleted_at IS NULL` ห้าม Hardcode
2. **ความสอดคล้องของสถาปัตยกรรม Dynamic Admin CMS และทำเนียบทีม LEQs (34 ตาราง 3NF + Soft-Delete):**
   - ตารางใหม่ครบทั้ง 11 ตารางตรงกัน 100% ระหว่าง `01`, `02`, และ `03`: `project_settings`, `target_groups`, `team_profiles`, `activities`, `pr_announcements`, `media_gallery`, `activity_registrations`, `field_events`, `field_checkins`, `dynamic_form_templates`, และ `dynamic_form_submissions`
   - API Endpoints ทีมงาน (`/api/v1/public/team`, `/api/v1/admin/team`, `/api/v1/admin/team/import-leqs`), สลักชื่อ (slugs), ไฟล์ภาพ `speaker_*.png`, และสีประจำสเฟียร์ตรงกันทุกเอกสาร
   - แบบจำลองเสริม IPCC Tier 1 $\text{N}_2\text{O}$ & Carbon Footprint (`docs/02` หัวข้อ 4.3) แยกชัดเจนจากตัวเศษ SROI หลักเพื่อคงหลัก Conservative Valuation
3. **ความสอดคล้องของ Schema, Auth และ Scientific Contracts:**
   - `durian_plots.phenological_stage` (6 รหัส `S1_RECOVERY`–`S6_MATURITY`), `bionplus_qc_tests`, `social_engineer_records`, คอลัมน์ `rcbd_measurements` (`soil_avail_n`, `spad_value`, ฯลฯ), คอลัมน์ `sroi_records` (`displacement_pct`, `discount_rate_pct`, `evidence_hash`), ค่า ENUM ตัวพิมพ์เล็ก (`passed`/`pre`/`post`), ระบบยืนยันตัวตนเกษตรกร **PIN 6 หลัก** (`/api/v1/auth/pin-login`), และบีบอัดภาพฝั่งไคลเอนต์ **`<= 350 KB`** สอดคล้องตรงกันทุกเอกสาร

---

## 4. ภาพรวมสถาปัตยกรรมระบบนิเวศดิจิทัลและวงจรงานบริการวิชาการ (Unified System Architecture)

```mermaid
flowchart TB
    subgraph PublicAndAdmin["ชั้นหน้าบ้านสาธารณะและระบบหลังบ้านไดนามิก (PR & Admin CMS)"]
        PR["Public PR & LEQs Team Portal\n(pr_announcements, media_gallery, team_profiles 6 ท่าน, QR แชร์)"]
        REG["Online Registration & e-Ticket\n(activities, activity_registrations, Waitlist, Dedup)"]
        CMS["Admin Back-Office CMS\n(CRUD ชุมชน, MOU, target_groups, team_profiles, project_settings, งบ 280k)"]
    end

    subgraph RolePortals["5 พอร์ทัลปฏิบัติการตามบทบาท (6 RBAC Roles)"]
        P1["1. Farmer PWA\n(PIN 6 หลัก | AI -25% N | ใบเสร็จ)"]
        P2["2. Social Engineer Portal\n(4 เครื่องมือ | 3 วิชา | GPS Check-in)"]
        P3["3. Bio-NPlus Lab & CE\n(300 ชุด | ≥3 รุ่น | 20 QC | QR)"]
        P4["4. Researcher & Analytics Center\n(RCBD ANOVA | Paired t | GVH/SROI | N2O/Carbon | Export)"]
        P5["5. Executive & MOU Dashboard\n(BCG/SDGs/Live Budget Burn | PDPA Masked)"]
    end

    subgraph Core["PHP 8.2+ REST API (/api/v1/*) บน XAMPP / RBRU Server"]
        API["Auth/RBAC + PDPA Guard + Soft-Delete\n+ Idempotent Offline Sync + Dynamic Form Engine + QR/PDF/XLSX"]
    end

    subgraph Science["Python 3.11+ Scientific Analytics (FastAPI :8001 / CLI Fallback)"]
        AI["Hybrid Rule+ML AI\n(ลด N ≥25%, ต้นทุน ≥20%)"]
        STAT["Dynamic Multi-Community Stats\n(Combined RCBD ANOVA/DMRT + Paired t/Hake <g>)"]
        IMP["Dynamic GVH (≥15%), Live-Budget SROI (≥1.5x)\n+ IPCC Tier 1 N2O/Carbon + SHA-256 Audit"]
    end

    subgraph Data["Persistence Layer"]
        DB[("MySQL 8.0 / MariaDB 10.6+\n34 ตาราง 3NF (InnoDB utf8mb4)")]
        FS["Protected File Storage\n(Team/PR Media, ใบเสร็จ, ภาพภาคสนาม ≤350KB)"]
    end

    PR & REG & CMS --> API
    P1 & P2 & P3 & P4 & P5 -->|"HTTPS JSON / Offline Sync"| API
    API <-->|"Internal HTTP / CLI JSON"| AI & STAT & IMP
    API --> DB & FS
    AI & STAT & IMP -.->|"Read/Write via API"| DB
```

---

## 5. ตารางเชื่อมโยงตัวชี้วัดและวงจรงานบริการวิชาการ (End-to-End KPI & Lifecycle Traceability Matrix)

| ขอบเขต / กิจกรรม | ตัวชี้วัดหรือความสามารถหลัก | เป้าหมายเชิงปริมาณ | ตารางฐานข้อมูลหลัก (`01`) | เอนจิน / ตัวทดสอบ (`02`) | พอร์ทัล / สื่อส่งมอบ (`03`) |
| :---: | :--- | :---: | :--- | :--- | :--- |
| **Admin CMS & LEQs Team** | จัดการข้อมูลหลักแบบไดนามิก (ชุมชน, MOU, กลุ่มเป้าหมาย, คณะทำงาน LEQs 6 ท่าน, KPI, งบ) | No Hardcoding + Soft-Delete + Audit Log + JSON Sync | `project_settings`, `communities`, `target_groups`, `team_profiles`, `budget_tracking`, `audit_logs` | Dynamic Budget/KPI Loader + LEQs Domain Matrix / **F6, F7** | Admin Back-Office CMS & LEQs Team Profile Manager |
| **PR & รับสมัคร** | ประชาสัมพันธ์ข่าว/ทำเนียบทีม LEQs + รับสมัครออนไลน์กันนับซ้ำ + เช็คอินภาคสนาม | QR e-Ticket + Waitlist + GPS/QR Check-in + Dynamic Forms | `activities`, `pr_announcements`, `media_gallery`, `activity_registrations`, `field_events`, `field_checkins`, `dynamic_form_templates`, `dynamic_form_submissions` | Auto-Dedup (`dedup_key`) + Schema Validation | Public PR Portal + Online Registration + Dynamic Survey Builder |
| **กิจกรรมที่ 1** | ระบบแนะนำปุ๋ย AI เฉพาะแปลง ลด N เคมี และลดต้นทุนปุ๋ยเคมีต่อไร่ | ลด N **$\ge 25\%$**, ลดต้นทุน **$\ge 20\%$** | `durian_plots`, `soil_leaf_analyses`, `ai_recommendations`, `fertilizer_logs` | Hybrid Rule+ML (`eta_bio_N >= 0.25`) + Least-Cost Blend / **F1, F2, F3, F4** | พอร์ทัล 1: Farmer Mobile Web App (PWA, PIN 6 หลัก) |
| **กิจกรรมที่ 2** | ผลิตและควบคุมคุณภาพ `RBRU Bio-NPlus` (`PND2-3` + `SND3-3`) | **300 ชุด** (Lab) + **$\ge 3$ รุ่น** (วิสาหกิจ) + **20 QC** | `bionplus_batches`, `bionplus_qc_tests`, `bionplus_distributions` | เกณฑ์ `CFU >= 1e8`, `NH4+`, Purity, 90d / **F4** | พอร์ทัล 3: Bio-NPlus Lab & Enterprise + ป้าย QR รุ่นผลิต |
| **กิจกรรมที่ 3** | แปลงทดลอง RCBD (2 พื้นที่ × 4 กรรมวิธี T1–T4 × 4 ต้น × 16 สัปดาห์) | **48 ตัวอย่าง**ดิน/ใบ; T2/T3 $>$ T1 ($p<0.05$) ไร้ขาด N | `rcbd_trials`, `rcbd_plot_units`, `rcbd_measurements`, `rcbd_anova_results` | Combined RCBD ANOVA + DMRT across $K$ ชุมชน / **F5, F7** | พอร์ทัล 4: Researcher Cockpit (กราฟ 16 สัปดาห์) |
| **กิจกรรมที่ 4** | อบรมเกษตรกร 2 รุ่น (30+30 ไม่นับซ้ำ 15 ครัวเรือนวิสาหกิจ) + วิศวกรสังคม 12 คน | **60 ราย**; BCG **$\ge 85\%$**; **60 ชุด**; **100 คู่มือ**; **3 วิชา / 4 เครื่องมือ** | `training_cohorts`, `training_enrollments`, `pre_post_assessments`, `social_engineer_records` | Paired $t$-test / Wilcoxon + Hake's $\langle g \rangle$ / **F7** | Training LMS (วิทยากรหลัก 2 + พี่เลี้ยง LEQs 4) + คู่มือ XeLaTeX/QR/WebAR + พอร์ทัล 2 |
| **กิจกรรมที่ 5** | ประเมิน GVH (ทปอ.), SROI แบบไดนามิก (**ไม่รวม KPI ผลผลิตทุเรียน**) + ผลประโยชน์ร่วม SDG 13 | **GVH $\ge 15\%$**, **SROI $\ge 1.5\times$** (หารด้วยงบสด 280,000 บ.) + เสริม $\text{N}_2\text{O}$/$\text{CO}_2\text{e}$ | `gvh_surveys`, `sroi_records`, `budget_tracking` | Paired GVH + Conservative NPV SROI + IPCC Tier 1 $\text{N}_2\text{O}$ / **F6, F7** | Self-Service Analytics & Export Center (XLSX/CSV/PDF) + พอร์ทัล 5 |

---

## 6. แผนงบประมาณ 280,000 บาท (Dynamic Baseline) และแผนส่งมอบ Sprint 1–5

### 6.1 เมทริกซ์งบประมาณปรับปรุงรายกิจกรรมและรายไตรมาส (Exact 280,000 THB — Editable in Admin CMS)

| กิจกรรมหลัก | รายละเอียดรายการย่อย (ราคาต่อหน่วยจำนวนเต็ม) | Q1 (บาท) | Q2 (บาท) | Q3 (บาท) | Q4 (บาท) | รวม (บาท) | สปรินต์ |
| :--- | :--- | ---: | ---: | ---: | ---: | ---: | :---: |
| **กิจกรรมที่ 1:** ระบบ AI แนะนำปุ๋ยเฉพาะแปลง | พัฒนาระบบเว็บแอป (15,000) + ชุดตรวจดิน/อุปกรณ์ดิจิทัล (25,000) | 40,000 | — | — | — | **40,000** | Sprint 1 |
| **กิจกรรมที่ 2:** ผลิต Bio-NPlus 300 ชุด + QC | ผู้ช่วยแล็บ 1×4ด.×6,250 (25,000 Q1) + อาหาร/กากน้ำตาล/300 ชุด×150 (45,000 Q2) + QC 20×500 (10,000 Q2) | 25,000 | 55,000 | — | — | **80,000** | Sprint 1–2 |
| **กิจกรรมที่ 3:** แปลงทดลอง RCBD 16 สัปดาห์ | RA 2×4ด.×4,500 (27,000 Q2 + 9,000 Q3 = 36,000) + 48 ตัวอย่าง×400 (19,200 Q3) + เดินทาง 7×2,000 (8,000 Q2 + 6,000 Q3 = 14,000) + วัสดุแปลง (800 Q3) | — | 35,000 | 35,000 | — | **70,000** | Sprint 3 |
| **กิจกรรมที่ 4:** อบรมเกษตรกร 60 ราย (2 รุ่น) | อาหารกลางวัน (7,200) + อาหารว่าง (4,200) + วิทยากร 2 ท่าน 12 ชม. (14,400) + ชุดเริ่มต้น 60×500 (30,000) + คู่มือ 100 เล่ม (6,200) | — | — | 62,000 | — | **62,000** | Sprint 4 |
| **กิจกรรมที่ 5:** ประเมินผล GVH/SROI & รายงาน | วิเคราะห์ GVH/SROI (12,000) + รายงานฉบับสมบูรณ์/เผยแพร่ (11,000) + ติดตามหลังโครงการ 2×2,500 (5,000) | — | — | — | 28,000 | **28,000** | Sprint 5 |
| **รวมงบประมาณรายไตรมาส (บาท)** | **ฐานตั้งต้นใน `budget_tracking` (19 รายการ) — แก้ไข/เพิ่ม/Soft-Delete ได้ใน Admin CMS** | **65,000** | **90,000** | **97,000** | **28,000** | **280,000** | **ปิดงบ 6 ส.ค. 70** |

### 6.2 แผนการพัฒนาและส่งมอบรายสปรินต์ (25 พฤศจิกายน 2569 – 6 สิงหาคม 2570)
- **Sprint 1 (25 พ.ย. 2569 – 31 ม.ค. 2570 | Q1: 65,000 บ.):** สร้างฐานข้อมูล **34 ตาราง 3NF** + Seed 2 ชุมชน, คณะทำงาน LEQs 6 ท่าน (`team_profiles` + Sync JSON จาก `LOQs-xAI2027`), งบ 280,000 บ. + **Admin Back-Office CMS** + **Public PR & LEQs Team Portal** + **Online Registration (Dedup/e-Ticket)** + Farmer PWA (MVP, PIN 6 หลัก, AI ลด N $\ge 25\%$) + Social Engineer Portal (4 เครื่องมือ) + CI Gate `pytest` (F1–F3)
- **Sprint 2 (1 ก.พ. – 31 มี.ค. 2570 | Q2 ต้น: 55,000 บ.):** เปิดใช้งาน Bio-NPlus Lab & Community Enterprise Portal + **Field Check-in (GPS/QR)** + **Dynamic Survey Builder** + ผลิต Bio-NPlus 300 ชุด (Lab) และขยายเชื้อวิสาหกิจ ต.บ่อพลอย $\ge 3$ รุ่น + ตรวจ QC 20 ตัวอย่างปลดล็อกป้าย QR (`qc_status = 'passed'`)
- **Sprint 3 (1 เม.ย. – 31 พ.ค. 2570 | Q2 ปลาย–Q3 ต้น: 70,000 บ.):** เปิดใช้งาน Researcher RCBD Cockpit (W0–W12, 2 พื้นที่, T1–T4, อัปโหลด 48 ตัวอย่างโดยทีมเคมีวิเคราะห์/ชีวมณฑล LEQs) + Python Combined ANOVA/DMRT Engine (F5, F7) + เกษตรกรบันทึกใบเสร็จซื้อปุ๋ยใน `fertilizer_logs` ($\le 350\text{ KB}$)
- **Sprint 4 (1 มิ.ย. – 10 ก.ค. 2570 | Q3: 62,000 บ.):** จัดอบรมเชิงปฏิบัติการ 2 รุ่น (60 รายไม่นับซ้ำ) โดยวิทยากรหลัก 2 ท่าน + ทีมพี่เลี้ยงเฉพาะทาง LEQs 4 ท่าน ผ่านระบบรับสมัคร QR e-Ticket + Training LMS (Pre/Post-test อัตโนมัติ, Paired $t$-test/Hake's $\langle g \rangle$, BCG $\ge 85\%$, e-Certificate) + แจก Starter Kits 60 ชุด และคู่มือเกษตรกร 100 เล่ม (XeLaTeX/PDF/EPUB/WebAR)
- **Sprint 5 (11 ก.ค. – 6 ส.ค. 2570 | Q4: 28,000 บ.):** ปิดข้อมูล RCBD W16 รัน ANOVA/DMRT ฉบับสมบูรณ์ + เปิด **Self-Service Analytics & Export Center** (Excel/CSV/PDF/LaTeX) + ประเมิน GVH ($\ge 15\%$), SROI ($\ge 1.5\times$ หารด้วยงบสดจาก DB) และรายงานเสริม IPCC Tier 1 $\text{N}_2\text{O}$/Carbon Footprint (SDG 13.3.1) ผ่าน Falsifier F6–F7 + ส่งมอบระบบให้ ทต.บ่อพลอย, ทต.ช้างข้าม และปิดเบิกจ่ายครบ 280,000 บาทภายใน **6 สิงหาคม 2570**

---

## 7. เกณฑ์ประกันคุณภาพ 5 ด่านและชุดทดสอบวิทยาศาสตร์ (Antigravity 5 Quality Gates & Falsifiers F1–F7)

1. **Gate 1 — Scientific & Mathematical Truth:** รัน `pytest` (`analytics_py/tests/test_scientific_falsifiers.py`) ผ่าน 100% ครบทั้ง **7 ตัวทดสอบ**: F1 Mass Balance, F2 N-Deficiency Guardrail, F3 Cost Conservation, F4 QC Gate, F5 RCBD ANOVA/DMRT Parity ($< 10^{-6}$ เทียบ R/SciPy), **F6 Dynamic Budget SROI (280,000 บ., Soft-Delete, Monotonicity) & GVH Deduplication**, และ **F7 Dynamic Multi-Community Stratified Analytics & Paired Pre/Post Hake's $\langle g \rangle$**
2. **Gate 2 — Independent Text & Proof Audit:** คู่มือเกษตรกร 100 เล่ม ข่าว PR ข้อสอบ BCG และรายงานฉบับสมบูรณ์ผ่านการตรวจโดยคณะทำงาน LEQs ปราศจากภาษาซ้ำซากและอ้างอิงวิชาการ/แบบประเมิน ทปอ. ถูกต้อง
3. **Gate 3 — 3D / WebAR & Visual Integrity:** โมเดล `.glb` ขนาด $< 3\text{ MB}$ ไร้ Memory Leak และสแกนภาพ Marker จากคู่มือพิมพ์ติดแม่นยำทั้ง Android/iOS
4. **Gate 4 — Runtime & Browser Audit:** ทดสอบทั้ง 5 พอร์ทัล + Public PR/Team + Admin CMS ด้วย DevTools/Lighthouse (PWA & Accessibility $\ge 90$), **Zero uncaught console errors**, ทดสอบ Offline Sync, Soft-Delete, และตรวจสอบ RBAC/PDPA (ผู้บริหาร/MOU เห็นเฉพาะข้อมูลสรุปที่ปิดบัง PII)
5. **Gate 5 — Build & Delivery Packaging:** ติดตั้งพร้อมใช้งานบน Local XAMPP และ RBRU Production Server (HTTPS TLS 1.3 + `systemd` Python service + Daily `mysqldump`), คอมไพล์ XeLaTeX ไร้ข้อผิดพลาด, ทดสอบสแกน QR ทุกจุด (PR, e-Ticket, 300 ชุด Bio-NPlus, 60 Starter Kits, 100 คู่มือ) ผ่าน 100% และปิดเบิกจ่ายภายใน **6 สิงหาคม 2570**

---

## 8. ดัชนีเอกสารแบบพิมพ์เขียวและขั้นตอนถัดไป (Blueprint Index & Next Steps)

| ลำดับ | เอกสารแบบพิมพ์เขียว | ขอบเขตเนื้อหาหลัก (Rev. 3 Verified) |
| :---: | :--- | :--- |
| **01** | [docs/01-system-architecture-and-db.md](./docs/01-system-architecture-and-db.md) | สถาปัตยกรรมระบบ XAMPP/PHP/Python/PWA, ERD & SQL DDL **34 ตาราง 3NF** (รวม `team_profiles` คณะทำงาน LEQs 6 ท่าน, Admin CMS, PR, Registration, Field Ops, Dynamic Forms), ตารางงบ **280,000 บาท** (19 รายการ), REST API `/api/v1/*`, RBAC 6 บทบาท, ความปลอดภัย/PDPA และแผนติดตั้ง |
| **02** | [docs/02-ai-engine-and-scientific-specs.md](./docs/02-ai-engine-and-scientific-specs.md) | เมทริกซ์กำกับดูแลทางวิทยาศาสตร์ทีม LEQs 6 ท่าน, อัลกอริทึม AI Hybrid Rule+ML (ลด N $\ge 25\%$, ต้นทุน $\ge 20\%$), มาตรฐาน QC `RBRU Bio-NPlus` (300 ชุด + $\ge 3$ รุ่น + 20 QC), Combined RCBD ANOVA+DMRT ข้าม $K$ ชุมชน, Paired $t$-test/Hake's $\langle g \rangle$, สูตร GVH/SROI อ่านงบสดจาก DB (`SUM(planned_amount)`), แบบจำลองเสริม IPCC Tier 1 $\text{N}_2\text{O}$/Carbon และชุดทดสอบ `pytest` (**F1–F7**) |
| **03** | [docs/03-ux-modules-edtech-and-roadmap.md](./docs/03-ux-modules-edtech-and-roadmap.md) | UX/UI 5 พอร์ทัล + **Public PR & LEQs Team Portal** (การ์ดโปรไฟล์ 6 ท่านพร้อมภาพ/สีจาก `LOQs-xAI2027`) + **Admin Back-Office CMS & LEQs Team Manager** + **Online Registration & QR e-Ticket** + **Dynamic Survey Builder** + **Self-Service Analytics & Export Center**, อบรม 2 รุ่น (60 ราย, BCG $\ge 85\%$), คู่มือ 100 เล่ม (XeLaTeX/PDF/EPUB/WebAR), Roadmap Sprint 1–5 (280,000 บ.) และ 5 Quality Gates |

### ขั้นตอนเริ่มต้นลงมือพัฒนา Sprint 1 (Ready-to-Execute Checklist)
1. สร้างโครงสร้างโฟลเดอร์ `public/`, `app/`, `analytics_py/`, `database/`, `storage/` ใน `/Applications/XAMPP/xamppfiles/htdocs/AcadServ2027/` ตาม `docs/01` หัวข้อ 4.1 และคัดลอกภาพทีม LEQs จาก `LOQs-xAI2027/assets/images/team/`
2. รัน Migration สร้างฐานข้อมูล `acadserv2027` (**34 ตาราง 3NF**) และ Seed ข้อมูลตั้งต้น `project_settings`, 2 ชุมชน, `target_groups`, `team_profiles` (LEQs 6 ท่าน), `activities` และตารางงบประมาณ 19 รายการ (280,000 บาท)
3. พัฒนาโมดูล Python `analytics_py/` พร้อมรันชุดทดสอบ `pytest` (**F1–F7**) ให้ผ่านเป็น CI Gate แรก ควบคู่กับการสร้าง Admin Back-Office CMS, Public PR/LEQs Team, Online Registration และ Farmer PWA (MVP)
