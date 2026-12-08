# รายงานการตรวจสอบคุณภาพแบบ Peer Review และความสอดคล้องตามชัยพฤกษ์โมเดล
## ชุดคู่มือปฏิบัติการบริการวิชาการ มรภ.รำไพพรรณี ประจำปีงบประมาณ พ.ศ. 2570 (`AcadServ2027`)

> **ผู้ตรวจสอบอิสระ:** Independent Technical, Proposal Compliance & Chaiyapruek Model Verifier (`@verifier`)  
> **มาตรฐานการตรวจรับ:** `/rbru-latex-textbook-builder` (Academic B5 XeLaTeX) + `/rbru-chaiyapruek-model` (8 รูปแบบการสอนเชิงรุก) + `/jct-cover` (ปกคู่ผู้เขียนร่วม 3D Pixar/Ghibli)  
> **คำสั่งคอมไพล์ยืนยัน:** `bash manual/build_manuals.sh` (`/Library/TeX/texbin/xelatex` + `/Library/TeX/texbin/makeindex`, 3 รอบสมบูรณ์)  
> **ผลการประเมินรวม:** **ผ่านมาตรฐานระดับดีมากครบทั้ง 3 เล่ม (ALL 3 PDFs COMPILED CLEANLY — 0 Fatal Errors, 0 Missing Characters)**

---

## 1. สรุปผลการคอมไพล์และตรวจความสมบูรณ์ทางเทคนิค (XeLaTeX Build & Typography Audit)

| เล่มที่ | ชื่อคู่มือ (Academic B5 `176×250 mm`) | ไฟล์ผลลัพธ์ (`.pdf`) | จำนวนหน้า | ดัชนี (`makeindex`) | Fatal Errors (`^!`) | Missing Chars (`□`) | สถานะ |
| :---: | :--- | :--- | :---: | :---: | :---: | :---: | :---: |
| **เล่มที่ 1** | **คู่มือปฏิบัติการการผลิตหัวเชื้อปุ๋ยชีวภาพ RBRU Bio-NPlus และการใช้ระบบ AI จัดการธาตุอาหารสวนทุเรียนเฉพาะแปลง** (`@ai-science`) | [manual_01_farmer_bionplus/main.pdf](./manual_01_farmer_bionplus/main.pdf) | **34 หน้า** | 43 คำ (0 rejected) | **0** | **0** | **PASS** |
| **เล่มที่ 2** | **คู่มือปฏิบัติการวิศวกรสังคมและการทดลองภาคสนาม RCBD สวนทุเรียนตามกรอบชัยพฤกษ์โมเดล** (`@edtech-ux`) | [manual_02_social_engineer_rcbd/main.pdf](./manual_02_social_engineer_rcbd/main.pdf) | **26 หน้า** | 24 คำ (0 rejected) | **0** | **0** | **PASS** |
| **เล่มที่ 3** | **คู่มือการใช้งานระบบบริการวิชาการดิจิทัล AcadServ2027 (Admin CMS, AI Engine และชุดประเมินผล GVH/SROI)** (`@verifier`) | [manual_03_admin_cms_ops/main.pdf](./manual_03_admin_cms_ops/main.pdf) | **26 หน้า** | 40 คำ (0 rejected) | **0** | **0** | **PASS** |
| **รวม** | **ชุดคู่มือปฏิบัติการมาตรฐาน มรภ.รำไพพรรณี ครบชุด 3 เล่ม** | **86 หน้า (Print-Ready B5)** | **86 หน้า** | **107 คำ** | **0** | **0** | **100% PASS** |

### รายการตรวจรับมาตรฐานจัดหน้า XeLaTeX (`manual/styles/rbru_acadserv_b5.sty`)
- **ขนาดหน้าและระยะขอบ:** B5 มาตรฐาน (`176 × 250 mm`, `top=24mm`, `bottom=24mm`, `inner=25mm`, `outer=20mm`) ครบทั้ง 3 เล่ม
- **ฟอนต์ภาษาไทยและการตัดคำ:** `Sarabun` + `polyglossia` (`\XeTeXlinebreaklocale "th"`) ปราศจากสัญลักษณ์กล่องสี่เหลี่ยม (`Missing character = 0` ทุกเล่ม)
- **มาตรฐานคำอธิบายภาพ/ตาราง:** ตั้งค่า `\captionsetup{labelsep=space}` ไม่มีเครื่องหมายทวิภาค (`:`) หลังคำว่า "รูปที่" และ "ตารางที่"
- **หน้าปกคู่และ CIP/ISBN:** ใช้ปกคู่ผู้เขียนร่วม 3D Pixar/Ghibli (`manual/figures/cover_coauthors_bionplus.jpg`) ผ่าน `\makecoverjct` (Thai-on-Top / English-Below + TikZ `fadings`) และหน้า CIP/ISBN ผ่าน `\makecippage` อ้างอิงจำนวนหน้าจริงด้วย `\pageref*{LastPage}`

---

## 2. การตรวจสอบความถูกต้องของข้อเท็จจริงโครงการ FY 2570 (Proposal Compliance Matrix)

| ประเด็นข้อเท็จจริงโครงการ FY 2570 | เล่มที่ 1 (Farmer/Bio-NPlus) | เล่มที่ 2 (SE/RCBD) | เล่มที่ 3 (Admin CMS/Ops) | ผลการตรวจ |
| :--- | :---: | :---: | :---: | :---: |
| งบประมาณฐานไดนามิก **280,000 บาท** (Q1 65k / Q2 90k / Q3 97k / Q4 28k) | ครบถ้วน | ครบถ้วน | ครบถ้วน | **PASS** |
| ระยะเวลา **25 พ.ย. 2569 – 6 ส.ค. 2570** & พอร์ทัล `https://aidar.rbru.ac.th/acadserv2027/` | ครบถ้วน | ครบถ้วน | ครบถ้วน | **PASS** |
| 2 พื้นที่ MOU (ต.บ่อพลอย จ.ตราด & ต.ช้างข้าม จ.จันทบุรี) & **60 รายไม่นับซ้ำ** (15 วิสาหกิจ) | ครบถ้วน | ครบถ้วน | ครบถ้วน | **PASS** |
| คณะทำงานสหวิทยาการ **ทีม LEQs 6 ท่าน** + นศ.วิศวกรสังคม 12 คน (3 วิชา: `4103701`, `4104601`, `4014973`) | ครบถ้วน | ครบถ้วน | ครบถ้วน | **PASS** |
| **RBRU Bio-NPlus** (*P. vlassakiae* `PND2-3` + *A. nematophilus* `SND3-3`, 300 ชุด + $\ge 3$ รุ่น + 20 QC) | ครบถ้วน | ครบถ้วน | ครบถ้วน | **PASS** |
| แปลงทดลอง **RCBD 4 กรรมวิธี (T1–T4) × 4 ซ้ำ × 16 สัปดาห์** (48 ตัวอย่าง, **ไม่มี KPI ผลผลิตทุเรียน**) | ครบถ้วน | ครบถ้วน | ครบถ้วน | **PASS** |
| KPI หลัก: ลด N $\ge 25\%$, ลดต้นทุน $\ge 20\%$, BCG $\ge 85\%$, GVH $\ge 15\%$, SROI $\ge 1.5\times$ | ครบถ้วน | ครบถ้วน | ครบถ้วน | **PASS** |
| แบบจำลองเสริม **IPCC Tier 1 $\text{N}_2\text{O}$/Carbon** (SDG 13.3.1) แยกจากตัวเศษ SROI หลัก | ครบถ้วน | ครบถ้วน | ครบถ้วน | **PASS** |
| ฐานข้อมูล 34 ตาราง `as27_*`, 71 `fk_as27_*`, PIN 6 หลัก, ภาพ $\le 350$ KB, PDPA PII Masking | ครบถ้วน | ครบถ้วน | ครบถ้วน | **PASS** |

---

## 3. การตรวจสอบการบูรณาการกรอบชัยพฤกษ์โมเดล (RBRU Chaiyapruek Model Audit)

ทั้ง 3 เล่มบูรณาการกรอบการจัดการเรียนรู้เชิงรุก **ชัยพฤกษ์โมเดล (RBRU Chaiyapruek Model)** ผ่านชุดมาโครมาตรฐาน `manual/styles/chaiyapruek_macros.tex` ครบทั้งภาคบรรยายและภาคปฏิบัติ:
- **เล่มที่ 1 (Farmer & Bio-NPlus):** ใช้ `chaiyapruekbox` (**5B Model**), `kdabox` (**KDA Model** ฝึกผลิตและตรวจ F4 QC 90 วัน + 6 ระยะ `S1–S6`), `pcprojectbox` (**PPP+P Model** ฝึกใช้แอป AI ลด N $\ge 25\%$), ตัวอย่างคำนวณ (`worked`), แผนภาพ TikZ 4 รูป และคำถาม Bloom's 3 ระดับครบทั้ง 5 บท
- **เล่มที่ 2 (Social Engineer & RCBD):** บูรณาการตาราง 8 รูปแบบชัยพฤกษ์โมเดล + แผนภาพวงจร `\chaiyapruekcyclediagram`, `chaiyapruekbox`, `caekidbox` (**แคะ คิด ค้น คาย ครบ** สำหรับ 4 เครื่องมือวิศวกรสังคม), `kdabox` (แปลง RCBD 16 สัปดาห์), `pcprojectbox` (**PC 5P 1C** ส่งมอบ MOU 2 เทศบาล), กล่อง `pathogen` กำกับขอบเขตไม่มี KPI ผลผลิตทุเรียน และคำถาม Bloom's 3 ระดับครบทั้ง 5 บท
- **เล่มที่ 3 (Admin CMS & Ops):** บูรณาการ `\chaiyapruekbadge` (**IK / KDA**, **PPP+P**, **5B / Share Identity**, **PC 5P 1C**), `kdabox` (ตรวจสอบ Dual-Engine DB), `worked` (ตัวอย่างผลกระทบงบไดนามิก 280k ต่อ SROI), `chaiyapruekbox` (ตรวจ Security Hardening 403 & PDPA), `pcprojectbox` (รัน QA ก่อนปิดงบ 6 ส.ค. 2570) และคำถาม Bloom's 3 ระดับครบทั้ง 4 บท

---

## 4. เกณฑ์ประเมินคุณภาพแบบ Peer Review (ระดับรองศาสตราจารย์ / ตำราดีมาก มรภ.รำไพพรรณี)

| ด้านการประเมิน | ผลตรวจประเมิน | ระดับคุณภาพ |
| :--- | :--- | :---: |
| 1. ความถูกต้องและทันสมัยของเนื้อหาทางวิทยาศาสตร์และวิศวกรรม | สอดคล้อง 100% กับระบบจริง (`aidar.rbru.ac.th/acadserv2027/`), ผลการทดสอบ Falsifiers F1–F7 (13/13 PASS) และข้อเสนอโครงการ FY 2570 | **ดีมาก (Excellent)** |
| 2. โครงสร้างการเรียนรู้เชิงรุกและการวัดผล | ครบองค์ประกอบ Bloom's Taxonomy 3 ระดับ, Worked Examples, แผนภาพ TikZ เวกเตอร์ และกิจกรรมชัยพฤกษ์โมเดลทุกบท | **ดีมาก (Excellent)** |
| 3. มาตรฐานรูปเล่ม สื่อประกอบ และระบบค้นคว้าท้ายเล่ม | หน้าปกคู่ 3D Pixar/Ghibli, หน้า CIP/ISBN อัตโนมัติ, สารบัญภาพ/ตาราง, อภิธานศัพท์สองภาษา, บรรณานุกรม APA และดัชนีคำค้น 107 รายการ | **ดีมาก (Excellent)** |
| 4. ความพร้อมในการตีพิมพ์และเผยแพร่ (100 เล่มพิมพ์ + PDF ดิจิทัล) | คอมไพล์ผ่าน 3 รอบสมบูรณ์ **0 Fatal Errors, 0 Missing Characters** พร้อมส่งโรงพิมพ์ขนาด B5 และเผยแพร่บนเว็บพอร์ทัลได้ทันที | **พร้อมตีพิมพ์ (Print-Ready)** |
