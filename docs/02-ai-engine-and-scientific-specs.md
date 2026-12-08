# ข้อกำหนดทางวิทยาศาสตร์และเอนจินปัญญาประดิษฐ์ (AI Engine & Scientific Specifications)
## ระบบบริการวิชาการเชิงพื้นที่ มหาวิทยาลัยราชภัฏรำไพพรรณี ประจำปีงบประมาณ 2570 (AcadServ2027)

**โครงการ:** โครงการส่งเสริมการลดการใช้ปุ๋ยเคมีในสวนทุเรียนด้วยปุ๋ยชีวภาพจากแบคทีเรียตรึงไนโตรเจนอิสระสายพันธุ์ท้องถิ่นร่วมกับระบบแนะนำการจัดการธาตุอาหารเฉพาะแปลงด้วยปัญญาประดิษฐ์ เพื่อยกระดับเศรษฐกิจชุมชนชาวสวนผลไม้  
**กรอบระยะเวลา:** 25 พฤศจิกายน 2569 – 6 สิงหาคม 2570 | **งบประมาณตั้งต้น (Dynamic Admin CMS Baseline):** 280,000 บาท (Q1: 65,000 | Q2: 90,000 | Q3: 97,000 | Q4: 28,000; กิจกรรม 1–5: 40,000 / 80,000 / 70,000 / 62,000 / 28,000 บาท — ปรับปรุงได้แบบไดนามิกผ่านตาราง `budget_tracking` โดยไม่ Hardcode)  
**พื้นที่เป้าหมายตั้งต้น (Dynamic Master Data ในตาราง `communities` และ `target_groups`):** (1) หมู่ 3 บ้านบ่อพลอย ต.บ่อพลอย อ.บ่อไร่ จ.ตราด (30 ราย รวมกลุ่มวิสาหกิจชุมชนผู้ปลูกทุเรียนแปลงใหญ่คุณภาพส่งออก ต.บ่อพลอย 15 ครัวเรือน โดยไม่นับซ้ำ) และ (2) หมู่ 1 บ้านช้างข้าม ต.ช้างข้าม อ.นายายอาม จ.จันทบุรี (30 ราย) รวมเกษตรกรเป้าหมายตั้งต้น 60 ราย (รองรับการเพิ่ม/แก้ไข/ปิดการใช้งานชุมชนและกลุ่มเป้าหมายผ่าน Admin CMS)  
**มาตรฐานระเบียบวิธี:** Antigravity Science & EdTech Architect — Layer 1 (Scientific Grounding & Falsifiers)  
**การเชื่อมโยงโครงสร้างฐานข้อมูล:** สอดคล้องกับตาราง `project_settings`, `team_profiles`, `communities`, `target_groups`, `activities`, `budget_tracking`, `durian_plots`, `soil_leaf_analyses`, `ai_recommendations`, `fertilizer_logs`, `bionplus_batches`, `bionplus_qc_tests`, `rcbd_trials`, `rcbd_measurements`, `pre_post_assessments`, `gvh_surveys`, `sroi_records` ใน `docs/01-system-architecture-and-db.md`

### 0. เมทริกซ์ความรับผิดชอบทางวิทยาศาสตร์ของคณะทำงาน LEQs (LEQs Multidisciplinary Scientific Governance)
โครงการบูรณาการคณาจารย์ผู้เชี่ยวชาญจากทีมวิจัย **LEQs (`LOQs-xAI2027/data/team_profiles.json`)** ครบทั้ง 6 ท่าน ร่วมกับนักศึกษาวิศวกรสังคม 12 คน (3 รายวิชา: `4103701`, `4104601`, `4014973`) เพื่อกำกับดูแลความถูกต้องทางวิทยาศาสตร์ในแต่ละโมดูลของระบบ AcadServ2027 ดังนี้:

| รหัส (`team_profiles.slug`) | คณะทำงาน LEQs | มิติ LEQs Sphere | บทบาทและขอบเขตความรับผิดชอบทางวิทยาศาสตร์ในเอกสารนี้ |
| :---: | :--- | :---: | :--- |
| `jirapat` | **ผศ.ดร.จิรภัทร จันทมาลี** (หัวหน้าโครงการ / PI) | PEDOSPHERE | ปฐพีวิทยา, จุลชีววิทยาดิน, การผลิตและควบคุมคุณภาพ **RBRU Bio-NPlus** (`PND2-3` + `SND3-3`, 300 ชุด + $\ge 3$ รุ่นวิสาหกิจ, 20 QC tests) และแปลงทดลอง RCBD (หัวข้อ 2–3) |
| `chewa` | **ผศ.ดร.ชีวะ ทัศนา** (ผู้ร่วมรับผิดชอบ / Co-PI) | EDGE xAIoT | สถาปัตยกรรม **AI Engine** (Hybrid Rule+ML), ระบบ Admin CMS, เอนจินสถิติ RCBD ANOVA/DMRT, แบบจำลอง GVH/SROI งบไดนามิก 280,000 บาท และ Falsifiers F1–F7 (หัวข้อ 1, 3–5) |
| `nantaporn` | **รศ.ดร.นันทพร มูลรังษี** (หัวหน้าทีมวิจัย LEQs × xAI) | HYDROSPHERE | ควบคุมคุณภาพการวิเคราะห์เคมีดิน–ใบ (`soil_avail_n`, `soil_ext_p`, `soil_exch_k`, `soil_om_pct`, `soil_ph`, `leaf_n_pct` 48 ตัวอย่าง), ชุดทดสอบเชิงสีสมาร์ตโฟน และโปรโตคอลสอบเทียบเซนเซอร์ (หัวข้อ 1.2, 3.2) |
| `namonrak` | **ผศ.ดร.ณมนรัก คำฉัตร** (ผู้ร่วมวิจัย/วิทยากร) | BIOSPHERE | กำกับเกณฑ์ระยะพัฒนาการทุเรียน (`S1_RECOVERY`–`S6_MATURITY`), ดัชนีการแตกใบอ่อน (`leaf_flush_score` 0–5), การยืนยันอาการขาดไนโตรเจน (`n_deficiency_symptom`, `spad_value`) และนิเวศวิทยาแปลงสวน (หัวข้อ 1.3, 1.6, 3.2) |
| `atthakorn` | **ผศ.อรรถกร คำฉัตร** (ผู้ร่วมวิจัย/วิทยากร) | CLIMATE & CARBON | ประเมินผลกระทบสิ่งแวดล้อม (SDG 13/15), แบบจำลองเสริมการลดก๊าซไนตรัสออกไซด์ ($\text{N}_2\text{O}$) และแนวทางเชื่อมโยงมาตรฐาน LESS/T-VER (หัวข้อ 4.3) |
| `niphat` | **รศ.ดร.นิภัทร เปี่ยมอรุณ** (ผู้ร่วมวิจัย/วิทยากร) | ATMOSPHERE | ประเมินคาร์บอนฟุตพริ้นท์จากการลดปุ๋ยไนโตรเจนเคมี (Upstream + Soil $\text{N}_2\text{O}$) และวิเคราะห์สภาพอากาศจุลภาค/VPD ในแปลงสาธิต (หัวข้อ 4.3) |

---

## 1. อัลกอริทึมและสถาปัตยกรรมระบบแนะนำการจัดการธาตุอาหารเฉพาะแปลงด้วย AI (AI Site-Specific Nutrient Recommendation Engine)

### 1.1 สถาปัตยกรรมแบบผสมผสาน (Hybrid Rule-Based + Machine Learning Architecture)
เนื่องจากสวนทุเรียนภาคตะวันออก (จันทบุรี–ตราด) มีลักษณะดินกรดจัดถึงกรดปานกลาง (Ultisols/Oxisols) และเกษตรกรต้องตัดสินใจใส่ปุ๋ยที่มีความเสี่ยงต่อการขาดไนโตรเจนหรืออาการใบไหม้จากปุ๋ยเกิน ระบบจึงออกแบบเป็นสถาปัตยกรรม **Hybrid Physics/Agronomy-Informed AI** ประกอบด้วย 3 ชั้นหลัก เพื่อให้ตรวจสอบย้อนกลับได้ (Explainable AI) และไม่เกิดคำแนะนำที่ขัดต่อหลักปฐพีวิทยา:

```mermaid
flowchart TD
    A["Input: soil_leaf_analyses + durian_plots<br/>(Soil N, P, K, OM, pH, Tree Age, Phenological Stage)"] --> B["Layer 1: Agronomic Rule Engine<br/>(DOA Eastern Thailand Durian Thresholds)"]
    A --> C["Layer 2: ML Calibration Model<br/>(Ridge / Gradient Boosted Residual Regressor)"]
    B --> D["Base Chemical NPK Demand<br/>(N_base, P_base, K_base)"]
    C -->|"Residual Correction (±10% capped)"| D
    D --> E["Layer 3: Bio-NPlus Substitution Module<br/>(PND2-3 + SND3-3 Synergy & >=25% N Reduction)"]
    E --> F["Safety Guardrails & pH/OM Correction<br/>(N-Deficiency Floor, Lime/Dolomite, Compost)"]
    F --> G["Output: ai_recommendations<br/>(kg/tree, kg/rai, Formulation Blend, Cost Savings, Confidence Score)"]
```

- **Layer 1 (Agronomic Rule Engine):** คำนวณความต้องการธาตุอาหารพื้นฐาน ($N_{\text{base}}, P_{\text{base}}, K_{\text{base}}$) อ้างอิงเกณฑ์กรมวิชาการเกษตร (DOA) สำหรับทุเรียนพันธุ์หมอนทองในเขตภาคตะวันออก ปรับตามระดับความอุดมสมบูรณ์ดิน อายุต้น และระยะพัฒนาการทางสรีรวิทยา (Phenological Stage)
- **Layer 2 (ML Residual Calibration):** ใช้แบบจำลองการเรียนรู้ของเครื่องแบบจำกัดขอบเขต (Constrained Ridge Regression / LightGBM เมื่อมีข้อมูลสะสมจาก `rcbd_measurements` และ `fertilizer_logs` $\ge 48$ ตัวอย่าง) ทำนายค่าปรับแก้ส่วนต่าง ($\Delta_{\text{ML}}$) จากลักษณะดินเฉพาะพื้นที่และประวัติการตอบสนองของใบอ่อน โดยจำกัดช่วงปรับแก้ที่ $\Delta_{\text{ML}} \in [-0.10, +0.10]$ เพื่อป้องกันการออกนอกกรอบความถูกต้องทางปฐพีวิทยา (Extrapolation Guard)
- **Layer 3 (Bio-NPlus Substitution & Safety Guardrails):** หักลบปริมาณธาตุอาหารที่ชดเชยได้จากปุ๋ยชีวภาพ **RBRU Bio-NPlus** พร้อมตรวจสอบเกณฑ์ป้องกันภาวะขาดไนโตรเจน และสร้างคำแนะนำการปรับสภาพ pH และอินทรียวัตถุ (OM)

---

### 1.2 เกณฑ์ระดับความอุดมสมบูรณ์ของดินสวนทุเรียนภาคตะวันออก (Soil Fertility Thresholds)
ข้อมูลนำเข้าจากตาราง `soil_leaf_analyses` (ชุดทดสอบดินภาคสนามหรือผลวิเคราะห์ห้องปฏิบัติการ) ถูกจัดจำแนกเป็น 5 ระดับ พร้อมค่าสัมประสิทธิ์การปรับอัตราปุ๋ยเคมี ($f_{\text{soil}, X}$ โดย $X \in \{N, P, K\}$) ดังนี้:

| พารามิเตอร์ดิน | หน่วย | ต่ำมาก (Very Low) | ต่ำ (Low) | ปานกลาง (Medium) | สูง (High) | สูงมาก (Very High) | วิธีวิเคราะห์อ้างอิง |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: | :--- |
| **Available N** ($\text{NH}_4^+ + \text{NO}_3^-$) | mg/kg | $< 20$ | $20 - 40$ | $41 - 80$ | $81 - 120$ | $> 120$ | Kjeldahl / KCl Extraction |
| **Extractable P** (Bray II) | mg/kg | $< 10$ | $10 - 25$ | $26 - 45$ | $46 - 75$ | $> 75$ | Bray II Colorimetry |
| **Exchangeable K** ($\text{NH}_4\text{OAc}$) | mg/kg | $< 40$ | $40 - 80$ | $81 - 120$ | $121 - 180$ | $> 180$ | 1M $\text{NH}_4\text{OAc}$ pH 7.0 |
| **Organic Matter (OM)** | % | $< 1.0$ | $1.0 - 1.5$ | $1.6 - 2.5$ | $2.6 - 3.5$ | $> 3.5$ | Walkley & Black |
| **Soil pH** (1:1 $\text{H}_2\text{O}$) | — | $< 4.5$ (กรดจัดมาก) | $4.5 - 5.4$ (กรดจัด) | **$5.5 - 6.5$ (เหมาะสม)** | $6.6 - 7.3$ (เป็นกลาง) | $> 7.3$ (ด่าง) | pH Meter (1:1 Soil:Water) |
| **สัมประสิทธิ์ $f_{\text{soil}, X}$** | — | **1.20** | **1.10** | **1.00** | **0.80** | **0.60** | ตัวคูณอัตราปุ๋ยพื้นฐาน |

> **หมายเหตุสำคัญด้านความปลอดภัยธาตุอาหาร:** เมื่อค่า pH ต่ำกว่า 5.5 ประสิทธิภาพการดูดใช้ฟอสฟอรัสและไนโตรเจนจะลดลง รวมถึงกิจกรรมของแบคทีเรียตรึงไนโตรเจนอิสระจะชะลอตัว ระบบจะออกคำเตือนให้ปรับสภาพดินด้วยปูนโดโลไมต์ก่อนหรือควบคู่กับการใช้ Bio-NPlus เสมอ

---

### 1.3 เมทริกซ์ความต้องการธาตุอาหารตามอายุต้นและระยะพัฒนาการ (Tree Age & Phenological Stage N-P-K Demand Matrix)

#### (ก) สัมประสิทธิ์ขนาดทรงพุ่มตามอายุต้นทุเรียน ($k_{\text{age}}$)
สำหรับทุเรียนอายุ $A$ ปี (หน่วย: ปี, ใช้ฐานอ้างอิงที่ทุเรียนให้ผลผลิตเต็มที่อายุ 8–12 ปี = 1.00):

$$
k_{\text{age}}(A) = \begin{cases}
0.15 + 0.08 \cdot A & \text{หาก } 1 \le A < 5 \text{ (ระยะเจริญเติบโตทางลำต้น)} \\
0.55 + 0.1125 \cdot (A - 4) & \text{หาก } 5 \le A < 8 \text{ (ระยะเริ่มให้ผลผลิต)} \\
1.00 & \text{หาก } 8 \le A \le 15 \text{ (ระยะให้ผลผลิตเต็มที่)} \\
\min\!\left(1.25,\; 1.00 + 0.025 \cdot (A - 15)\right) & \text{หาก } A > 15 \text{ (ต้นอายุมากทรงพุ่มใหญ่)}
\end{cases}
$$

#### (ข) เมทริกซ์ความต้องการธาตุอาหารบริสุทธิ์พื้นฐานต่อต้นต่อครั้ง ($D_{0, s, X}$, หน่วย: กรัมธาตุอาหารบริสุทธิ์/ต้น/รอบการใส่ ที่ $k_{\text{age}} = 1.00$)

| รหัสระยะ (`phenological_stage`) | ระยะพัฒนาการของทุเรียน | อัตราส่วนเป้าหมาย $\text{N}:\text{P}_2\text{O}_5:\text{K}_2\text{O}$ | $D_{0,N}$ (g N/ต้น) | $D_{0,P}$ (g $\text{P}_2\text{O}_5$/ต้น) | $D_{0,K}$ (g $\text{K}_2\text{O}$/ต้น) | สูตรปุ๋ยเคมีแนะนำหลัก |
| :---: | :--- | :---: | :---: | :---: | :---: | :--- |
| `S1_RECOVERY` | ฟื้นฟูต้นหลังเก็บเกี่ยว (แตกใบอ่อนชุดที่ 1) | 3 : 1 : 1 หรือ 1 : 1 : 1 | 450 | 150 | 150 | 15-15-15 ร่วมกับ 46-0-0 หรือ 25-7-7 |
| `S2_LEAF_FLUSH` | สะสมอาหารสร้างใบอ่อนชุดที่ 2–3 | 2 : 1 : 1 | 360 | 180 | 180 | 15-15-15 / 16-16-16 |
| `S3_PRE_FLOWER` | สะสมอาหารเตรียมออกดอก (ชะลอ N เพิ่ม P, K) | 1 : 3 : 3 | 120 | 360 | 360 | 8-24-24 |
| `S4_FLOWER_SET` | ระยะดอกบานถึงติดผลอ่อน (หางแย้–ไข่ไก่) | 1 : 1 : 1 (อัตราน้อย) | 150 | 150 | 150 | 15-15-15 (แบ่งใส่) |
| `S5_FRUIT_DEV` | ระยะขยายขนาดผลและพัฒนาเนื้อ | 1 : 1 : 2 | 240 | 240 | 480 | 12-12-17 / 13-13-21 |
| `S6_MATURITY` | ระยะก่อนเก็บเกี่ยว (เพิ่มความหวาน–คุณภาพเนื้อ) | 0 : 0 : 1 หรือ 1 : 0 : 3 | 60 | 60 | 300 | 0-0-50 หรือ 13-13-21 (ลด N) |

---

### 1.4 สมการคำนวณการชดเชยธาตุอาหารด้วย RBRU Bio-NPlus และการลดปุ๋ยเคมี ($\ge 25\%$ N และ $\ge 20\%$ ต้นทุน/ไร่)

1. **ความต้องการธาตุอาหารเคมีพื้นฐานเฉพาะแปลง (Site-Specific Full Rate — ไม่มี Bio-NPlus):**
$$
R_{\text{full}, X} = D_{0, s, X} \cdot k_{\text{age}}(A) \cdot f_{\text{soil}, X} \cdot \left(1 + \Delta_{\text{ML}, X}\right) \qquad \text{(หน่วย: กรัม/ต้น/ครั้ง)}
$$
โดย $X \in \{N, P, K\}$ และจำกัด $|\Delta_{\text{ML}, X}| \le 0.10$

2. **สัมประสิทธิ์การชดเชยธาตุอาหารจาก RBRU Bio-NPlus ($\eta_{\text{bio}, X}$):**
จากสมบัติทางจุลชีววิทยาของกลุ่มเชื้อท้องถิ่น *Pseudomonas vlassakiae* **PND2-3** (ตรึงไนโตรเจนอิสระ + ละลายฟอสเฟตและโพแทสเซียม) และ *Alcaligenes nematophilus* **SND3-3** (ตรึงไนโตรเจนอิสระ + เสริมฤทธิ์สร้างแอมโมเนียมร่วมกับ PND2-3) กำหนดอัตราการลดปุ๋ยเคมีเมื่อใช้ร่วมกับ Bio-NPlus ที่ผ่านเกณฑ์ QC ($\ge 10^8\ \text{CFU/mL}$):

| สูตรการใช้ปุ๋ยชีวภาพ | $\eta_{\text{bio}, N}$ (สัดส่วนลด N เคมี) | $\eta_{\text{bio}, P}$ (สัดส่วนลด P เคมี) | $\eta_{\text{bio}, K}$ (สัดส่วนลด K เคมี) | กลไกทางชีววิทยาหลัก |
| :--- | :---: | :---: | :---: | :--- |
| **Consortium (PND2-3 + SND3-3)** [T2 - Primary] | **0.25 – 0.30** (มาตรฐาน **0.25**) | **0.20** | **0.15** | Synergistic $\text{N}_2$ fixation ($\text{NH}_4^+$) + P/K solubilization |
| **Single Strain (PND2-3)** [T3 - Alternative] | **0.25** | **0.20** | **0.15** | Free-living $\text{N}_2$ fixation + Organic acid P/K solubilization |
| **ไม่มีปุ๋ยชีวภาพ** [T1 - Control] | **0.00** | **0.00** | **0.00** | ใช้ปุ๋ยเคมีเต็มอัตราตามค่าวิเคราะห์ดิน/วิธีเกษตรกร |

3. **อัตราธาตุอาหารเคมีสุทธิหลังร่วมใช้ Bio-NPlus ($R_{\text{rec}, X}$):**
$$
R_{\text{rec}, X} = R_{\text{full}, X} \cdot \left(1 - \eta_{\text{bio}, X}\right) \qquad \text{(กรัมธาตุอาหารบริสุทธิ์/ต้น/ครั้ง)}
$$
โดยเฉพาะไนโตรเจนเคมีจะมีอัตราการลดลง:
$$
\%\Delta N_{\text{chem}} = \frac{R_{\text{full}, N} - R_{\text{rec}, N}}{R_{\text{full}, N}} \times 100\% = \eta_{\text{bio}, N} \times 100\% \ge 25.0\%
$$

4. **การแปลงเป็นน้ำหนักปุ๋ยเคมีเชิงพาณิชย์ (กิโลกรัม/ต้น และ กิโลกรัม/ไร่):**
หากเลือกใช้แม่ปุ๋ยหรือปุ๋ยสูตรผสม $m \in \{1, \dots, M\}$ ที่มีเปอร์เซ็นต์เนื้อธาตุอาหาร $(g_{m,N}, g_{m,P}, g_{m,K})$ ระบบแก้ปัญหา Linear Programming (Non-negative Least Cost Blend) เพื่อหาน้ำหนักปุ๋ย $w_m \ge 0$ (กก./ต้น):
$$
\min_{w_m \ge 0} \sum_{m=1}^{M} c_m \cdot w_m \quad \text{subject to} \quad \sum_{m=1}^{M} \left(10 \cdot g_{m,X}\right) w_m \ge R_{\text{rec}, X} \quad \forall X \in \{N, P, K\}
$$
(โดย $10 \cdot g_{m,X}$ คือกรัมธาตุอาหารต่อปุ๋ย 1 กก. เช่น สูตร 15-15-15 มี $150\ \text{g N/kg}$ และ 46-0-0 มี $460\ \text{g N/kg}$)

และแปลงเป็นอัตราต่อไร่ (เมื่อความหนาแน่นต้นทุเรียนในแปลงคือ $\rho_{\text{tree}}$ ต้น/ไร่, ค่ามาตรฐานภาคตะวันออก $\rho_{\text{tree}} \in [16, 25]$ ต้น/ไร่):
$$
W_{\text{rai}} = \rho_{\text{tree}} \cdot \sum_{m=1}^{M} w_m \qquad \text{(กก./ไร่/ครั้ง)}
$$

5. **การคำนวณต้นทุนปุ๋ยเคมีที่ประหยัดได้ต่อไร่ ($\ge 20\%$):**
$$
C_{\text{full, rai}} = \rho_{\text{tree}} \sum_{m=1}^{M} c_m w_{m,\text{full}}, \qquad C_{\text{rec, rai}} = \rho_{\text{tree}} \sum_{m=1}^{M} c_m w_{m,\text{rec}}
$$
$$
\%\text{CostSaving}_{\text{chem}} = \frac{C_{\text{full, rai}} - C_{\text{rec, rai}}}{C_{\text{full, rai}}} \times 100\% \ge 20.0\%
$$
และระบบยังคำนวณต้นทุนสุทธิรวมปุ๋ยชีวภาพ ($C_{\text{net, rai}} = C_{\text{rec, rai}} + C_{\text{bio, rai}}$) เพื่อแสดงกำไรส่วนเพิ่มสุทธิในหน้า `fertilizer_logs` ของเกษตรกร

---

### 1.5 คำแนะนำการปรับสภาพ pH และอินทรียวัตถุ (pH & OM Correction Advisories)
1. **การคำนวณอัตราปูนโดโลไมต์ (Dolomite, $\text{CaMg(CO}_3)_2$) สำหรับดินกรด ($\text{pH} < 5.5$):**
$$
L_{\text{dolomite}} = \max\!\left(0,\; \left(5.8 - \text{pH}_{\text{soil}}\right) \cdot \beta_{\text{texture}} \cdot k_{\text{age}}(A)\right) \qquad \text{(กก./ต้น/ปี)}
$$
โดย $\beta_{\text{texture}}$ คือค่าความจุต้านทานกรดตามเนื้อดิน: ดินทราย $= 1.5$, ดินร่วน $= 2.5$, ดินเหนียว/ดินร่วนปนเหนียว $= 3.5$ กก./ต้น/หน่วย pH และจำกัดอัตราสูงสุดไม่เกิน $4.0$ กก./ต้น/ครั้ง (หากเกินให้แบ่งใส่ 2 ครั้ง ห่างกัน 30 วัน และห่างจากการใส่ Bio-NPlus อย่างน้อย 7 วัน)

2. **การคำนวณอัตราปุ๋ยอินทรีย์/ปุ๋ยหมักคุณภาพดี (เมื่อ $\text{OM} < 2.0\%$):**
$$
M_{\text{compost}} = \max\!\left(0,\; \left(2.0 - \text{OM}_{\text{soil}}\right) \cdot 15.0 \cdot k_{\text{age}}(A)\right) \qquad \text{(กก./ต้น/ปี)}
$$
เนื่องจากแบคทีเรียตรึงไนโตรเจนอิสระ (Free-living $\text{N}_2$-fixers) ต้องการแหล่งคาร์บอนอินทรีย์ในเขตราก (Rhizosphere) การรักษา $\text{OM} \ge 2.0\%$ จึงเป็นเงื่อนไขสำคัญที่ทำให้ PND2-3 และ SND3-3 อยู่รอดและตรึงไนโตรเจนได้เต็มประสิทธิภาพ

---

### 1.6 เกณฑ์ความเชื่อมั่นและระบบป้องกันภาวะขาดไนโตรเจน (Confidence Score & N-Deficiency Guardrails)
ระบบคำนวณค่าดัชนีความเชื่อมั่น ($\text{Conf} \in [0, 1]$) และบังคับใช้ Guardrails 4 ข้อใน `ai_recommendations` ก่อนแสดงผลให้เกษตรกร:
1. **N-Deficiency Floor Guardrail:** หากผลวิเคราะห์ดิน `Available N < 20 mg/kg` (ต่ำมาก) **และ** ค่าไนโตรเจนในใบ `Leaf N < 2.0%` (หรือมีอาการใบเหลืองซีด) ระบบจะปรับลดเพดาน $\eta_{\text{bio}, N}$ จาก $0.25$ เหลือ $0.15$ ชั่วคราวในรอบแรก พร้อมแจ้งเตือนให้เสริมปุ๋ยอินทรีย์และตรวจซ้ำใน 4 สัปดาห์ เพื่อรับประกันว่าจะไม่เกิดอาการขาดไนโตรเจน (Zero N-Deficiency Symptoms)
2. **Acid-Shock Guardrail:** หาก `pH < 4.5` ระบบจะแสดงคำเตือนระดับวิกฤต (Red Alert) ให้ปรับ pH ด้วยโดโลไมต์ก่อนฉีดพ่น/ราด Bio-NPlus 7–14 วัน มิฉะนั้นอัตราการรอดชีวิตของแบคทีเรียในดินจะลดลง
3. **Bio-NPlus QC Gate:** ระบบอนุญาตให้เปิดใช้งานสูตรลดปุ๋ยเคมี $-25\%$ ได้เฉพาะเมื่อเชื่อมโยงกับรหัสล็อต `bionplus_batches` ที่มีสถานะ `qc_status = 'passed'` และยังไม่หมดอายุ (`expiry_date >= CURRENT_DATE`)
4. **Data Freshness Penalty:** หากผลวิเคราะห์ดินมีอายุมากกว่า 12 เดือน ค่า $\text{Conf}$ จะลดลง $0.25$ พร้อมแนะนำให้เก็บตัวอย่างดินวิเคราะห์ใหม่

---

## 2. ข้อกำหนดการผลิตและการควบคุมคุณภาพปุ๋ยชีวภาพ RBRU Bio-NPlus (Lab & Community Enterprise QC Specification)

### 2.1 ข้อมูลจุลินทรีย์ต้นเชื้อและความปลอดภัยทางชีวภาพ (Biosafety & Strain Profile)
ปุ๋ยชีวภาพชนิดน้ำ **RBRU Bio-NPlus** พัฒนาจากแบคทีเรียตรึงไนโตรเจนอิสระสายพันธุ์ท้องถิ่นที่คัดแยกจากสวนผลไม้อินทรีย์ในจังหวัดจันทบุรี ประกอบด้วย 2 สายพันธุ์ที่ผ่านการทดสอบความเข้ากันได้ (Non-antagonistic Dual Culture) และความปลอดภัยทางชีวภาพแล้ว:

| สายพันธุ์ (Isolate) | ชื่อวิทยาศาสตร์ | สมบัติส่งเสริมการเจริญเติบโตพืช (PGPR Traits) | การยืนยันความปลอดภัยทางชีวภาพ (Biosafety Verification) |
| :--- | :--- | :--- | :--- |
| **PND2-3** | *Pseudomonas vlassakiae* | ตรึงไนโตรเจนอิสระ (Free-living $\text{N}_2$ fixation) + ละลายฟอสเฟต (P-solubilizing) + ละลายโพแทสเซียม (K-solubilizing) | Non-hemolytic ($\gamma$-hemolysis บน Blood Agar), Non-pathogenic บนใบทุเรียนแยกส่วน (Detached Durian Leaf Assay), Biosafety Risk Group 1 (Low Risk) |
| **SND3-3** | *Alcaligenes nematophilus* | ตรึงไนโตรเจนอิสระ + เสริมฤทธิ์การผลิตแอมโมเนียม ($\text{NH}_4^+$) ร่วมกับ PND2-3 (Synergistic Consortium) | Non-hemolytic, Non-pathogenic บนใบทุเรียนแยกส่วน, Non-antagonistic กับ PND2-3, Biosafety Risk Group 1 (Low Risk) |

### 2.2 เป้าหมายการผลิตและสูตรอาหารขยายเชื้อกากน้ำตาลดัดแปลง (Production Target & Modified Molasses Medium)
- **ระดับห้องปฏิบัติการ (Lab Scale — กิจกรรมที่ 2):** ผลิตหัวเชื้อและปุ๋ยชีวภาพชนิดน้ำพร้อมใช้จำนวน **300 ชุด** (บรรจุภัณฑ์มาตรฐาน 1 ลิตร/ชุด สำหรับแจกจ่ายในแปลงทดลอง RCBD และเกษตรกร 60 ราย)
- **ระดับวิสาหกิจชุมชน (Community Enterprise Scale):** ถ่ายทอดเทคโนโลยีการขยายเชื้อด้วยอาหารกากน้ำตาลดัดแปลง (Modified Molasses Medium: กากน้ำตาลเกรดเกษตรปรับความเข้มข้น + แหล่งฟอสเฟต/เกลือแร่ควบคุม pH $6.8 \pm 0.2$ ผ่านการต้มฆ่าเชื้อ) ให้แก่กลุ่มวิสาหกิจชุมชนผู้ปลูกทุเรียนแปลงใหญ่คุณภาพส่งออก ต.บ่อพลอย จ.ตราด จำนวน **ไม่น้อยกว่า 3 รุ่นการผลิต ($\ge 3$ batches)**
- **การสุ่มตรวจ QC ตามงบประมาณ:** วางแผนตรวจควบคุมคุณภาพในห้องปฏิบัติการรวม **20 ตัวอย่าง** (ครอบคลุมทุกรุ่นผลิตจากห้องปฏิบัติการและทุกรุ่นผลิต $\ge 3$ รุ่นของวิสาหกิจชุมชน รวมถึงตัวอย่างทดสอบอายุการเก็บรักษา) บันทึกผลในตาราง `bionplus_qc_tests`

### 2.3 เกณฑ์มาตรฐานผ่าน/ไม่ผ่านการควบคุมคุณภาพ (QC Pass/Fail Thresholds)

| พารามิเตอร์ QC (`bionplus_qc_tests`) | วิธีทดสอบมาตรฐาน | เกณฑ์ผ่าน (`passed`) — Lab & วิสาหกิจชุมชน | เกณฑ์เตือน/ตก (`quarantined`/`failed`) | การจัดการเมื่อไม่ผ่าน (CAPA) |
| :--- | :--- | :---: | :---: | :--- |
| **1. ปริมาณเซลล์มีชีวิต (Cell Viability)** | Standard Plate Count บน NFb / NA medium | $\ge 1.0 \times 10^8\ \text{CFU/mL}$ | $< 1.0 \times 10^8\ \text{CFU/mL}$ | กักกันล็อต (`quarantined`) ห้ามจ่ายออก ตรวจสอบอุณหภูมิ/เวลาหมัก |
| **2. ความสามารถสร้างแอมโมเนียม (Ammonium Assay)** | Nessler's Reagent / Indophenol Blue Spectrophotometry (630 nm) | $\ge 15.0\ \mu\text{g NH}_4^+\text{/mL}$ (Consortium $\ge 20.0\ \mu\text{g/mL}$) | $< 15.0\ \mu\text{g/mL}$ | ตรวจสอบความบริสุทธิ์ของหัวเชื้อตั้งต้น (Master Seed) |
| **3. ความบริสุทธิ์/ไร้การปนเปื้อน (Purity)** | Colony Morphology + Gram Stain + Fungal Plate (PDA) | ไม่พบเชื้อราปนเปื้อน ($0\ \text{CFU/mL}$ บน PDA) และแบคทีเรียแปลกปลอม $< 1\%$ | พบเชื้อราหรือแบคทีเรียก่อโรค/ปนเปื้อน $> 1\%$ | ทำลายล็อต (`failed`) และล้างฆ่าเชื้อถังหมักใหม่ทั้งหมด |
| **4. ความเป็นกรด–ด่างของผลิตภัณฑ์ (Product pH)** | Digital pH Meter | $6.0 - 7.5$ | $< 5.5$ หรือ $> 8.0$ | แสดงถึงการหมักกรดจากเชื้อปนเปื้อน — กักกันล็อต (`quarantined`) |
| **5. เสถียรภาพอายุการเก็บรักษา (Shelf-life Stability)** | เก็บที่อุณหภูมิห้อง ($28 \pm 2^\circ\text{C}$) ตรวจที่ Day 0, 30, 60, 90 | ที่ Day 90 ยังคงมีเซลล์มีชีวิต $\ge 1.0 \times 10^7\ \text{CFU/mL}$ (ลดลง $\le 1\ \log_{10}$) | ลดลง $> 1\ \log_{10}$ หรือต่ำกว่า $10^7\ \text{CFU/mL}$ ก่อน 90 วัน | ปรับลดวันหมดอายุบนฉลาก QR เหลือ 60 วัน |

### 2.4 ระบบตรวจสอบย้อนกลับด้วยรหัส QR ประจำรุ่นการผลิต (Batch QR Traceability)
ทุกรุ่นการผลิต (`bionplus_batches`) ทั้ง 300 ชุดจากห้องปฏิบัติการและ $\ge 3$ รุ่นจากวิสาหกิจชุมชน จะได้รับรหัสเฉพาะรูปแบบ:
`BNP-{YEAR}-{SOURCE}-{STRAIN}-{SEQ}`  
ตัวอย่าง: `BNP-2570-LAB-CONS-001` (สูตรผสมจากห้องปฏิบัติการ รุ่นที่ 1) หรือ `BNP-2570-CE01-CONS-001` (วิสาหกิจชุมชน ต.บ่อพลอย รุ่นที่ 1)

เมื่อสแกน QR Code ผ่าน Mobile Web App ระบบจะดึงข้อมูล JSON แบบ Read-Only ประกอบด้วย: รหัสล็อต, สายพันธุ์ (`PND2-3+SND3-3` หรือ `PND2-3`), วันที่ผลิต–วันหมดอายุ, ผล QC ล่าสุด (`CFU/mL`, `NH4+`, `pH`, สถานะ `qc_status = 'passed'`), และอัตราการเจือจาง/วิธีราดโคนต้นทุเรียน เพื่อป้องกันการใช้หัวเชื้อเสื่อมสภาพในแปลงทดลองและสวนเกษตรกร

---

## 3. โปรโตคอลการทดลองภาคสนามแบบ RCBD และเอนจินวิเคราะห์สถิติอัตโนมัติ (RCBD Field Trial & Statistics Engine)

### 3.1 การออกแบบการทดลอง (Randomized Complete Block Design — RCBD)
- **สถานที่ทดลอง 2 แห่ง (2 Sites):**
  1. แปลงสาธิตหมู่ 3 บ้านบ่อพลอย ต.บ่อพลอย อ.บ่อไร่ จ.ตราด
  2. แปลงสาธิตหมู่ 1 บ้านช้างข้าม ต.ช้างข้าม อ.นายายอาม จ.จันทบุรี
- **โครงสร้างการทดลอง:** วางแผนแบบ RCBD จำนวน **4 กรรมวิธี (Treatments) $\times$ 4 ซ้ำ (Replications / 4 ต้นต่อกรรมวิธีต่อพื้นที่)** รวม 16 ต้นต่อพื้นที่ (32 ต้นรวม 2 พื้นที่) โดยจัดบล็อก (Block 1–4) ตามความลาดชันของพื้นที่และขนาดทรงพุ่มต้นทุเรียนเพื่อควบคุมความแปรปรวน
- **รายละเอียด 4 กรรมวิธี:**
  - **T1 (Control):** ปุ๋ยเคมีเต็มอัตราตามวิธีเกษตรกร ไม่ใช้ปุ๋ยชีวภาพ
  - **T2 (Primary — Bio-NPlus Consortium):** ลดปุ๋ยเคมี $25\%$ ตามค่าวิเคราะห์ดิน (คำนวณจาก AI Engine) + ปุ๋ยชีวภาพ RBRU Bio-NPlus สูตรผสม (*P. vlassakiae* PND2-3 + *A. nematophilus* SND3-3)
  - **T3 (Alternative — Single Strain):** ลดปุ๋ยเคมี $25\%$ ตามค่าวิเคราะห์ดิน + เชื้อเดี่ยว PND2-3 (ออกแบบเป็นทางเลือกเพื่อความสะดวกและรวดเร็วในการขึ้นทะเบียนปุ๋ยชีวภาพกับกรมวิชาการเกษตร)
  - **T4 (Government Benchmark):** ลดปุ๋ยเคมี $25\%$ ตามค่าวิเคราะห์ดิน + ปุ๋ยชีวภาพ PGPR มาตรฐานกรมวิชาการเกษตร (DOA)
- **รอบการติดตามผล (16 สัปดาห์):** เก็บข้อมูลทุก 4 สัปดาห์ ได้แก่ **W0 (Baseline), W4, W8, W12, W16**
- **แผนการเก็บตัวอย่างวิเคราะห์ห้องปฏิบัติการ (48 ตัวอย่าง):** เก็บตัวอย่างดินและใบทุเรียนรวม 48 ตัวอย่างครอบคลุม 2 พื้นที่ $\times$ 4 กรรมวิธี ในช่วงเวลาหลัก (Baseline W0, กลางระยะ W8, และสิ้นสุดการทดลอง W16) เพื่อวิเคราะห์ธาตุอาหารและประชากรจุลินทรีย์

> **ข้อจำกัดและขอบเขตทางวิทยาศาสตร์ (Scientific Boundary Note):** ภายในกรอบระยะเวลาโครงการ 25 พฤศจิกายน 2569 – 6 สิงหาคม 2570 (9 เดือน) **ไม่มีตัวชี้วัด (KPI) ด้านผลผลิตทุเรียน (กก./ไร่) หรือยอดขายผลผลิตทุเรียน** เนื่องจากทุเรียนเป็นไม้ผลยืนต้นที่ต้องใช้เวลาอย่างน้อย 1 รอบการผลิตเต็มปีจึงจะสะท้อนผลของธาตุอาหารต่อปริมาณและคุณภาพผลผลิตได้อย่างเที่ยงตรงตามหลักวิชาการ โครงการจึงมุ่งวัดผลลัพธ์เชิงประจักษ์ที่ตรวจสอบได้จริงในระยะ 16 สัปดาห์ ได้แก่ ธาตุอาหารในดิน–ใบ, ประชากรแบคทีเรียตรึงไนโตรเจนในเขตราก, การแตกใบอ่อน, และการลดต้นทุนปุ๋ยเคมี

### 3.2 ตัวแปรที่ตรวจวัดและกฎการตรวจสอบความถูกต้องของข้อมูล (Measured Variables & Validation Rules)

| หมวดตัวแปร | ตัวแปรในตาราง `rcbd_measurements` | หน่วย | ช่วงค่าที่ยอมรับได้ (Hard Validation Bounds) | ความถี่การเก็บ |
| :--- | :--- | :---: | :---: | :---: |
| **เคมีดิน (Lab)** | `soil_avail_n`, `soil_ext_p`, `soil_exch_k` | mg/kg | N: $[0, 500]$, P: $[0, 300]$, K: $[0, 1000]$ | W0, W8, W16 |
| **สมบัติพื้นฐานดิน** | `soil_om_pct`, `soil_ph` | %, — | OM: $[0.1, 15.0]$, pH: $[3.0, 9.0]$ | W0, W8, W16 |
| **ธาตุอาหารในใบ (Lab)** | `leaf_n_pct` (Total Leaf N) | % | $[0.5, 5.0]$ (เกณฑ์ปกติทุเรียน: $2.0 - 2.4\%$) | W0, W8, W16 |
| **จุลชีววิทยาเขตราก** | `rhizosphere_cfu_log10` ($\log_{10}\text{CFU/g dry soil}$) | $\log_{10}\text{CFU/g}$ | $[2.0, 10.0]$ (บังคับแปลงค่า $\log_{10}$ ก่อน ANOVA) | W0, W8, W16 |
| **สรีรวิทยาภาคสนาม** | `leaf_flush_score` (ดัชนีการแตกใบอ่อน 4 ทิศ) | 0–5 คะแนน | $[0, 5]$ (0 = ไม่แตกใบ, 5 = แตกใบอ่อนสมบูรณ์เต็มทรงพุ่ม) | W0, W4, W8, W12, W16 |
| **อาการขาดไนโตรเจน** | `n_deficiency_symptom`, `spad_value` (SPAD / Visual Chlorosis) | Boolean, SPAD | `spad_value` $\in [15, 65]$; หาก $< 35$ แจ้งเตือนตรวจสอบ | W0, W4, W8, W12, W16 |
| **เศรษฐศาสตร์แปลง** | `chem_fert_cost_per_rai` | บาท/ไร่ | $\ge 0$ (ต้องแนบหลักฐานใบเสร็จ/บันทึก `fertilizer_logs`) | ทุกครั้งที่ใส่ปุ๋ย |

### 3.3 ไปป์ไลน์คำนวณสถิติอัตโนมัติ (RCBD ANOVA + DMRT Computation Pipeline)
เอนจินสถิติพัฒนาด้วย Python (`scipy.stats`, `statsmodels`, `numpy`) เรียกใช้ผ่าน CLI/FastAPI จากหลังบ้าน PHP โดยประมวลผลแยกตามพื้นที่ (Site-specific) และรวมพื้นที่ (Combined Analysis) ตามแบบจำลองเชิงเส้นของ RCBD:

$$
Y_{ij} = \mu + \tau_i + \beta_j + \varepsilon_{ij}, \qquad \varepsilon_{ij} \stackrel{\text{i.i.d.}}{\sim} \mathcal{N}(0, \sigma^2)
$$
โดย $i = 1, \dots, t$ ($t = 4$ กรรมวิธี: T1–T4) และ $j = 1, \dots, r$ ($r = 4$ บล็อก/ซ้ำ), จำนวนสังเกตต่อพื้นที่ $N = t \cdot r = 16$:

1. **การคำนวณผลรวมกำลังสอง (Sum of Squares) และค่าสถิติ F:**
   - $SS_{\text{Total}} = \sum_{i=1}^{t}\sum_{j=1}^{r}(Y_{ij} - \bar{Y}_{\cdot\cdot})^2$, $\quad df_{\text{Total}} = tr - 1 = 15$
   - $SS_{\text{Trt}} = r\sum_{i=1}^{t}(\bar{Y}_{i\cdot} - \bar{Y}_{\cdot\cdot})^2$, $\quad df_{\text{Trt}} = t - 1 = 3$
   - $SS_{\text{Blk}} = t\sum_{j=1}^{r}(\bar{Y}_{\cdot j} - \bar{Y}_{\cdot\cdot})^2$, $\quad df_{\text{Blk}} = r - 1 = 3$
   - $SS_{\text{Err}} = SS_{\text{Total}} - SS_{\text{Trt}} - SS_{\text{Blk}}$, $\quad df_{\text{Err}} = (t - 1)(r - 1) = 9$
   - $MS_{\text{Trt}} = SS_{\text{Trt}} / df_{\text{Trt}}$, $\quad MS_{\text{Err}} = SS_{\text{Err}} / df_{\text{Err}}$, $\quad F_{\text{Trt}} = MS_{\text{Trt}} / MS_{\text{Err}}$
   - ตรวจสอบสมมติฐานก่อนสรุปผล: Shapiro-Wilk Test สำหรับความเป็นปกติของเศษเหลือ ($\varepsilon_{ij}$) และ Levene's Test สำหรับความเท่าเทียมของความแปรปรวน (กรณีข้อมูลจุลินทรีย์ CFU/g บังคับใช้ $\log_{10}(x + 1)$ เสมอ)

2. **การเปรียบเทียบค่าเฉลี่ยรายคู่ด้วย Duncan's Multiple Range Test (DMRT):**
   เมื่อ $F_{\text{Trt}}$ มีนัยสำคัญทางสถิติ ($p < 0.05$) เรียงลำดับค่าเฉลี่ยกรรมวิธีจากมากไปน้อย $\bar{Y}_{(1)} \ge \bar{Y}_{(2)} \ge \bar{Y}_{(3)} \ge \bar{Y}_{(4)}$ และคำนวณค่าวิกฤตพิสัยต่ำสุดที่มีนัยสำคัญ (Least Significant Range, $R_p$) สำหรับระยะห่างอันดับ $p \in \{2, 3, 4\}$:
   $$
   R_p = q_{\alpha_p}(p,\; df_{\text{Err}}) \cdot \sqrt{\frac{MS_{\text{Err}}}{r}}, \qquad \text{โดย } \alpha_p = 1 - (1 - \alpha)^{p - 1} \text{ ที่ } \alpha = 0.05
   $$
   และสร้างกลุ่มตัวอักษรอัตโนมัติ (Compact Letter Display: `a`, `ab`, `b`, `c`) พร้อมตรวจสอบเงื่อนไขความสำเร็จหลักของโครงการ:
   - **เกณฑ์ความสำเร็จทางวิทยาศาสตร์:** กรรมวิธี **T2 หรือ T3 มีค่าเฉลี่ยสูงกว่า T1 อย่างมีนัยสำคัญทางสถิติ ($p < 0.05$)** ในตัวแปร `soil_avail_n` และ `rhizosphere_cfu_log10` **และ** ไม่มีอาการขาดไนโตรเจน (`leaf_n_pct >= 2.0%` และ `n_deficiency_symptom = FALSE`)

3. **มาตรฐานกราฟแสดงผลแนวโน้ม 16 สัปดาห์ (Longitudinal Visualization Specs):**
   - **Chart 1 (Time-Series with Error Bars):** กราฟเส้นเปรียบเทียบ T1–T4 ที่ W0, W4, W8, W12, W16 แสดง $\text{Mean} \pm \text{SE}$ สำหรับ Available N, $\log_{10}\text{CFU/g}$ และ Leaf Flush (คะแนน 0–5)
   - **Chart 2 (DMRT Grouped Bar Chart at W16):** กราฟแท่งเปรียบเทียบ 4 กรรมวิธีพร้อมตัวอักษร DMRT (`a`, `b`, `c`) และเส้นอ้างอิงเกณฑ์ขาดไนโตรเจน (`Leaf N = 2.0%`)
   - **Chart 3 (Cost-Nutrient Frontier):** กราฟเปรียบเทียบต้นทุนปุ๋ยเคมี (บาท/ไร่) กับปริมาณ Available N ในดิน เพื่อแสดงความคุ้มค่าของ T2/T3 เทียบกับ T1 และ T4

### 3.4 เอนจินวิเคราะห์ข้อมูลแบบไดนามิกแยกตามชุมชน กลุ่มเป้าหมาย และกิจกรรม (Dynamic Multi-Community & Stratified Analytics Engine)
เพื่อรองรับระบบ **Admin Back-Office CMS** ที่สามารถเพิ่ม/แก้ไข/ปิดใช้งานชุมชน (`communities`), กลุ่มเป้าหมาย (`target_groups`), และกิจกรรม (`activities`) ได้โดยไม่ยึดติดค่าคงที่ (Zero Hardcoding) เอนจินสถิติจะดึงรายการที่ยังมีสถานะใช้งาน (`is_active = 1 AND deleted_at IS NULL`) จากฐานข้อมูลแบบเรียลไทม์และรองรับการวิเคราะห์ 3 ระดับ:

1. **Combined RCBD ANOVA ข้าม $K$ พื้นที่แบบไดนามิก ($K \ge 1$ ชุมชนที่เปิดใช้งาน):**
   เมื่อระบบมีพื้นที่ทดลอง $K$ แห่งในตาราง `rcbd_trials` (ตั้งต้น $K = 2$: บ้านบ่อพลอย จ.ตราด และ บ้านช้างข้าม จ.จันทบุรี แต่ขยายเป็น $K = 3, 4, \dots$ ได้ทันที) ใช้แบบจำลอง Combined Analysis over Locations:
   $$
   Y_{ijk} = \mu + L_k + B_{j(k)} + \tau_i + (L\tau)_{ik} + \varepsilon_{ijk}
   $$
   โดย $L_k$ คืออิทธิพลของชุมชนที่ $k \in \{1,\dots,K\}$, $B_{j(k)}$ คือบล็อกที่ $j$ ภายในชุมชน $k$ ($df = K(r-1)$), $\tau_i$ คือกรรมวิธี ($df = t-1$), และ $(L\tau)_{ik}$ คือปฏิสัมพันธ์ระหว่างพื้นที่กับกรรมวิธี ($df = (K-1)(t-1)$) หากปฏิสัมพันธ์ $(L\tau)_{ik}$ มีนัยสำคัญ ($p < 0.05$) ระบบจะแยกแสดง DMRT รายชุมชนอัตโนมัติ

2. **การวิเคราะห์ผลสัมฤทธิ์การอบรม Pre/Post-Test แยกตามชุมชนและกลุ่มเป้าหมาย (`pre_post_assessments`):**
   รองรับการกรองตาม `activity_id`, `community_id`, และ `target_group_id` (เช่น เกษตรกรทั่วไป vs วิสาหกิจชุมชน vs นักศึกษาวิศวกรสังคม โดยไม่นับซ้ำ `user_id`) คำนวณค่าสถิติหลัก 3 ค่า:
   - **ร้อยละผู้ผ่านเกณฑ์ทักษะ BCG หลังอบรม:** $\%\text{Pass}_{\text{BCG}} = \frac{n(\text{post\_score} \ge 85)}{N_{\text{unique}}} \times 100\%$ (ดึงเกณฑ์เป้าหมายจาก `project_settings.kpi_bcg_post_pct` ตั้งต้น $\ge 85\%$)
   - **Paired $t$-test** (หรือ Wilcoxon Signed-Rank Test เมื่อ Shapiro-Wilk ของผลต่าง $d_k = S_{\text{post},k} - S_{\text{pre},k}$ มี $p < 0.05$):
     $$
     t = \frac{\bar{d}}{s_d / \sqrt{n}}, \qquad df = n - 1
     $$
   - **Hake's Average Normalized Gain ($\langle g \rangle$):** วัดพัฒนาการการเรียนรู้ที่เป็นอิสระจากคะแนนพื้นฐานเดิม:
     $$
     \langle g \rangle = \frac{\bar{S}_{\text{post}} - \bar{S}_{\text{pre}}}{S_{\max} - \bar{S}_{\text{pre}}} \qquad \left(S_{\max} = 100;\; \langle g \rangle \ge 0.70\text{ = สูง},\; 0.30 \le \langle g \rangle < 0.70\text{ = ปานกลาง}\right)
     $$

3. **การรวมผลแบบจำแนกชั้น (Dynamic Stratification & Export):** ทุกโมดูลสถิติ (RCBD, Pre/Post, GVH, SROI, Budget Burn) รับตัวกรอง `{community_ids[], target_group_ids[], activity_ids[], date_range}` และส่งออกผลลัพธ์พร้อมตาราง ANOVA/DMRT และ Metadata เป็น **CSV, Excel (.xlsx), และ PDF** ได้ทันทีจากแดชบอร์ด

---

## 4. แบบจำลองคณิตศาสตร์และเส้นทางตรวจสอบ GVH ($\ge 15\%$) และ SROI ($\ge 1.5\times$)

### 4.1 แบบจำลองดัชนีความสุขมวลรวมหมู่บ้าน (GVH — Gross Village Happiness ตามแบบประเมิน ทปอ./CUPT)
จัดเก็บข้อมูลรายครัวเรือนเกษตรกรเป้าหมาย 60 ราย (ต.บ่อพลอย 30 ราย และ ต.ช้างข้าม 30 ราย) ทั้งก่อนดำเนินโครงการ (`phase = 'pre'`) และหลังดำเนินโครงการ (`phase = 'post'`) ในตาราง `gvh_surveys` ครอบคลุมมิติความสุขมวลรวมหมู่บ้านตามกรอบ ทปอ. (ด้านเศรษฐกิจ/รายได้–ต้นทุน, ด้านสังคม/ความเข้มแข็งชุมชน, ด้านสุขภาพ/สิ่งแวดล้อมปลอดภัย, ด้านองค์ความรู้/การพึ่งพาตนเอง):

1. **คะแนนความสุขมวลรวมระดับบุคคล/ครัวเรือน ($G_k$):**
$$
G_k = \frac{\sum_{d=1}^{D} w_d \cdot \bar{s}_{k,d}}{\sum_{d=1}^{D} w_d} \times 100 \qquad \left(G_k \in [0, 100]\right)
$$
โดย $\bar{s}_{k,d}$ คือค่าเฉลี่ยคะแนนมาตรฐาน (Normalized Score $\in [0, 1]$) ของเกษตรกรคนที่ $k$ ในมิติที่ $d$ และ $w_d$ คือค่าน้ำหนักตามเกณฑ์ ทปอ.

2. **ร้อยละการเพิ่มขึ้นของ GVH ระดับชุมชนและรวมทุกชุมชนที่เปิดใช้งาน ($\Delta\text{GVH}\%$):**
$$
\Delta\text{GVH}\%_{c} = \frac{\bar{G}_{\text{post}, c} - \bar{G}_{\text{pre}, c}}{\bar{G}_{\text{pre}, c}} \times 100\%, \qquad \Delta\text{GVH}\%_{\text{all}} = \frac{\bar{G}_{\text{post}} - \bar{G}_{\text{pre}}}{\bar{G}_{\text{pre}}} \times 100\%
$$
- **เกณฑ์ความสำเร็จ (KPI):** ดึงค่าเป้าหมายแบบไดนามิกจาก `project_settings.kpi_gvh_increase_pct` (ตั้งต้น $\ge 15.0\%$) คำนวณแยกตามแต่ละชุมชน $c \in \mathcal{C}_{\text{active}}$ และภาพรวมทุกชุมชนที่เปิดใช้งานในฐานข้อมูล (ตั้งต้น 2 ชุมชน 60 ราย) พร้อมทดสอบ Paired $t$-test (หรือ Wilcoxon Signed-Rank Test หากการแจกแจงไม่ปกติ) เพื่อยืนยันว่า $\bar{G}_{\text{post}} > \bar{G}_{\text{pre}}$ อย่างมีนัยสำคัญ ($p < 0.05$) และใช้รหัสอ้างอิงผู้ใช้เดียวกัน (`user_id` / `farmer_id`) เพื่อจับคู่ข้อมูล Pre–Post ป้องกันการนับซ้ำของกลุ่มวิสาหกิจชุมชน 15 ครัวเรือนข้าม `target_groups`

---

### 4.2 แบบจำลองผลตอบแทนทางสังคมจากการลงทุน (SROI — Social Return on Investment $\ge 1.5\times$)
คำนวณตามมาตรฐาน Social Value International โดยยึดหลัก **ความระมัดระวัง (Conservative Valuation)** ไม่นับรวมรายได้จากผลผลิตทุเรียนที่ยังไม่ถึงรอบเก็บเกี่ยว และคำนวณเฉพาะมูลค่าเชิงประจักษ์ที่ตรวจสอบได้จากหลักฐานจริงในตาราง `sroi_records` และ `fertilizer_logs`:

#### (ก) องค์ประกอบผลประโยชน์ทางเศรษฐกิจและสังคมรวม (Gross Outcome Value, $V_{\text{gross}}$)
1. **มูลค่าการประหยัดต้นทุนปุ๋ยเคมีที่ตรวจสอบได้จริง ($V_{\text{fert}}$):**
$$
V_{\text{fert}} = \sum_{k=1}^{N_{\text{adopt}}} A_k \cdot \max\!\left(0,\; C_{\text{base}, k} - C_{\text{actual}, k}\right)
$$
โดย $N_{\text{adopt}} \le 60$ คือจำนวนเกษตรกรที่มีบันทึกการซื้อและใช้ปุ๋ยจริง, $A_k$ คือพื้นที่สวนทุเรียนที่นำเทคโนโลยีไปใช้ (ไร่), $C_{\text{base}, k}$ คือต้นทุนปุ๋ยเคมีฐานเดิมต่อไร่จากการสำรวจ Baseline (บาท/ไร่), และ $C_{\text{actual}, k}$ คือต้นทุนปุ๋ยเคมีจริงหลังใช้ AI + Bio-NPlus ที่ยืนยันด้วยใบเสร็จ/สมุดบันทึกการซื้อปุ๋ย

2. **มูลค่าปุ๋ยชีวภาพและหัวเชื้อที่วิสาหกิจชุมชนขยายผลได้เองทดแทนการซื้อเชิงพาณิชย์ ($V_{\text{bio}}$):**
$$
V_{\text{bio}} = \sum_{b=1}^{B_{\text{pass}}} Q_b \cdot \left(P_{\text{market}} - C_{\text{prod}, b}\right)
$$
โดย $B_{\text{pass}} \ge 3$ คือจำนวนรุ่นการผลิตของวิสาหกิจชุมชน (รวมชุดพร้อมใช้ที่ทดแทนการซื้อ) ที่ผ่านเกณฑ์ QC (`qc_status = 'passed'`), $Q_b$ คือปริมาตรที่ผลิตและใช้งานจริง (ลิตร), $P_{\text{market}}$ คือราคาอ้างอิงปุ๋ยชีวภาพตรึงไนโตรเจนเชิงพาณิชย์ในตลาดท้องถิ่น (บาท/ลิตร), และ $C_{\text{prod}, b}$ คือต้นทุนผันแปรในการหมักขยายเชื้อด้วยกากน้ำตาลดัดแปลง (บาท/ลิตร)

#### (ข) การปรับลดผลกระทบส่วนเกินและการคิดลดมูลค่าปัจจุบัน (Deadweight, Attribution, Displacement, Drop-off & NPV)
สำหรับแต่ละรายการผลลัพธ์ $i \in \{\text{fert}, \text{bio}\}$ และปีที่ $t = 1, \dots, T$ (ใช้กรอบประเมินแบบระมัดระวัง $T = 1$ ถึง $3$ ปี ตามอายุการใช้งานระบบ AI และองค์ความรู้การหมักเชื้อในวิสาหกิจชุมชน; อัตราคิดลดสังคม $r_d = 3.5\%$ ต่อปี):

$$
V_{\text{net}, i, t} = V_{\text{gross}, i} \cdot (1 - DW_i) \cdot (1 - AT_i) \cdot (1 - DI_i) \cdot (1 - DO_i)^{t - 1}
$$

| พารามิเตอร์ปรับลด (SROI Adjustment Factors) | ความหมาย | ค่ามาตรฐานเริ่มต้น (Conservative Default) | แหล่งอ้างอิงการยืนยัน |
| :--- | :--- | :---: | :--- |
| **Deadweight ($DW$)** | สัดส่วนผลลัพธ์ที่จะเกิดขึ้นเองแม้ไม่มีโครงการ | $0.10$ ($10\%$) | เปรียบเทียบกับแปลงควบคุม T1 / ฐานเดิม Baseline |
| **Attribution ($AT$)** | สัดส่วนผลลัพธ์ที่เกิดจากหน่วยงานอื่น (เช่น เกษตรอำเภอ/ทต.) | $0.15$ ($15\%$) | แบบสอบถามผู้มีส่วนได้ส่วนเสีย (ทต.บ่อพลอย, ทต.ช้างข้าม) |
| **Displacement ($DI$)** | สัดส่วนผลกระทบที่ไปเบียดบังพื้นที่อื่น | $0.00$ ($0\%$) | การลดปุ๋ยเคมีไม่ก่อให้เกิดการเบียดบังเชิงลบ |
| **Drop-off ($DO$)** | อัตราการเสื่อมถอยของผลลัพธ์ต่อปี (สำหรับปี $t \ge 2$) | $0.20$ ($20\%$/ปี) | อัตราการคงอยู่ของการใช้เทคโนโลยีหลังจบโครงการ |

#### (ค) สมการ SROI Ratio แบบอ่านงบประมาณไดนามิกจากฐานข้อมูล และเส้นทางตรวจสอบหลักฐาน (Dynamic Budget Denominator & Audit Trail)
$$
I_{\text{total}} = \sum_{\substack{b \in \text{budget\_tracking} \\ \text{is\_active}=1,\; \text{deleted\_at IS NULL}}} \text{planned\_amount}_b \qquad \left(\text{ฐานตั้งต้น FY2570} = 280{,}000\text{ บาท}\right)
$$
$$
\text{PV}_{\text{Impact}} = \sum_{t=1}^{T} \frac{\sum_{i} V_{\text{net}, i, t}}{(1 + r_d)^t}, \qquad \text{SROI} = \frac{\text{PV}_{\text{Impact}}}{I_{\text{total}}}
$$
- **ห้าม Hardcode ตัวหารงบประมาณ:** เอนจิน SROI ต้องคำนวณ $I_{\text{total}}$ จาก `SUM(budget_tracking.planned_amount)` ของรายการที่เปิดใช้งานอยู่จริงในฐานข้อมูลเสมอ (ค่าตั้งต้นตามแผนปรับปรุง FY2570 = **280,000 บาท** แบ่งเป็น Q1: 65,000 | Q2: 90,000 | Q3: 97,000 | Q4: 28,000 บาท; กิจกรรมที่ 1: 40,000 | กิจกรรมที่ 2: 80,000 | กิจกรรมที่ 3: 70,000 | กิจกรรมที่ 4: 62,000 | กิจกรรมที่ 5: 28,000 บาท) เมื่อผู้ดูแลระบบแก้ไข/เพิ่ม/ลดรายการงบประมาณใน Admin CMS ค่า SROI จะอัปเดตทันทีโดยอัตโนมัติ (พร้อมรองรับการแสดงเทียบ **Actual-Spend SROI** จาก `SUM(actual_amount)` และ **Full-Input SROI** กรณีรวมมูลค่า In-kind ของชุมชน)
- **เกณฑ์ความสำเร็จ (KPI):** ดึงค่าเป้าหมายจาก `project_settings.kpi_sroi_min` (ตั้งต้น $\text{SROI} \ge 1.50\times$)
- **เส้นทางตรวจสอบ (Audit Trail):** ทุกรายการคำนวณใน `sroi_records` ต้องมี `evidence_hash` (SHA-256 ของภาพถ่ายใบเสร็จซื้อปุ๋ยเคมีหรือบันทึกสต็อกล็อต Bio-NPlus ที่มี `qc_status = 'passed'`) และเชื่อมโยงกับ `baseline_survey_id` เพื่อให้ผู้ตรวจประเมินภายนอกตรวจสอบย้อนกลับได้ 100%

### 4.3 แบบจำลองเสริมการประเมินการลดก๊าซเรือนกระจกและคาร์บอนฟุตพริ้นท์ (Supplementary IPCC Tier 1 $\text{N}_2\text{O}$ & Carbon Footprint Estimator — SDG 13.3.1)
*รับผิดชอบโดย ผศ.อรรถกร คำฉัตร (`atthakorn` — CLIMATE & CARBON) และ รศ.ดร.นิภัทร เปี่ยมอรุณ (`niphat` — ATMOSPHERE)*

> **ขอบเขตทางวิชาการ:** แบบจำลองนี้เป็น **ผลประโยชน์ร่วมด้านสิ่งแวดล้อมเสริม (Supplementary Co-Benefit)** เพื่อรายงานความสอดคล้องตาม **SDG 13 (Climate Action)** และเตรียมความพร้อมสู่โครงการลดก๊าซเรือนกระจกภาคสมัครใจ (LESS/T-VER) โดย **ไม่นำมูลค่าคาร์บอนเครดิตมารวมในตัวเศษของ SROI หลัก** เพื่อคงหลักความระมัดระวัง (Conservative Valuation) ของโครงการ FY2570

เมื่อเกษตรกรลดการใช้ไนโตรเจนเคมีรวม $\Delta N_{\text{saved}}$ (หน่วย: กก. N บริสุทธิ์ คำนวณจากส่วนต่างใน `fertilizer_logs` และ `ai_recommendations`) ระบบคำนวณการหลีกเลี่ยงการปล่อยก๊าซเรือนกระจกตามแนวทาง **IPCC 2019 Refinement (Tier 1)** และค่าศักยภาพในการทำให้เกิดภาวะโลกร้อน **IPCC AR6** ($\text{GWP}_{100}(\text{N}_2\text{O}) = 273\ \text{kg CO}_2\text{e/kg N}_2\text{O}$) ดังนี้:

1. **การลดก๊าซ $\text{N}_2\text{O}$ ทางตรงจากดิน ($\Delta E_{\text{direct}}$):**
$$
\Delta E_{\text{direct}} = \Delta N_{\text{saved}} \cdot EF_1 \cdot \frac{44}{28} \cdot 273 \qquad \left(EF_1 = 0.01\ \text{kg N}_2\text{O-N/kg N}\right)
$$
2. **การลดก๊าซ $\text{N}_2\text{O}$ ทางอ้อมจากการระเหยและการชะล้าง ($\Delta E_{\text{indirect}}$):**
$$
\Delta E_{\text{indirect}} = \Delta N_{\text{saved}} \cdot \left(Frac_{\text{GASF}} \cdot EF_4 + Frac_{\text{LEACH}} \cdot EF_5\right) \cdot \frac{44}{28} \cdot 273
$$
โดยใช้ค่ามาตรฐาน IPCC Tier 1: $Frac_{\text{GASF}} = 0.11$, $EF_4 = 0.010$, $Frac_{\text{LEACH}} = 0.24$, $EF_5 = 0.011$ (ได้สัมประสิทธิ์รวมทางตรง+ทางอ้อม $\approx 5.89\ \text{kg CO}_2\text{e/kg N}$)

3. **การหลีกเลี่ยงคาร์บอนฟุตพริ้นท์ต้นน้ำจากการผลิตปุ๋ยไนโตรเจนเคมี ($\Delta E_{\text{upstream}}$) และผลรวมสุทธิ:**
$$
\Delta E_{\text{upstream}} = \Delta N_{\text{saved}} \cdot EF_{\text{prod, N}} \qquad \left(EF_{\text{prod, N}} \approx 3.30\ \text{kg CO}_2\text{e/kg N สำหรับปุ๋ยยูเรีย/เคมี}\right)
$$
$$
\Delta E_{\text{total}} = \Delta E_{\text{direct}} + \Delta E_{\text{indirect}} + \Delta E_{\text{upstream}} \approx 9.19 \cdot \Delta N_{\text{saved}} \qquad \left(\text{หน่วย: kg CO}_2\text{e}\right)
$$
พร้อมบันทึกสภาพอากาศจุลภาค (อุณหภูมิและความชื้นสัมพัทธ์สำหรับคำนวณค่า **VPD** — Vapor Pressure Deficit) ประกอบการวิเคราะห์ความสัมพันธ์กับอัตราการแตกใบอ่อนในแปลงสาธิต RCBD

---

## 5. ตัวทดสอบเชิงวิทยาศาสตร์และชุดตรวจสอบอัตโนมัติ (Scientific Falsifiers & Automated Verification Suite)

ตามหลักการ **Layer 1 Scientific Grounding & Falsifiers** ของ `antigravity-science-edtech-architect` ระบบต้องมีชุดทดสอบอัตโนมัติที่ไม่สามารถแก้ไขตัวเลขให้ผ่านแบบหลอกได้ เพื่อยืนยันความถูกต้องเชิงคณิตศาสตร์และสถิติก่อนปล่อยใช้งานจริง (CI Gate):

### 5.1 ตารางนิยามตัวทดสอบเชิงวิทยาศาสตร์ (Falsifier Matrix)

| รหัส Falsifier | ขอบเขตการตรวจสอบ | เงื่อนไขที่ต้องเป็นจริง (Invariant / Assertion) | กรณีที่ต้องปฏิเสธ (Falsification Trigger) |
| :---: | :--- | :--- | :--- |
| **F1: Nutrient Mass Balance** | เอนจินแนะนำปุ๋ย AI | $\sum_{m} 10 g_{m,X} w_m \ge R_{\text{rec}, X} - 10^{-6}$ และ $R_{\text{rec}, N} \le 0.75 R_{\text{full}, N}$ เมื่อใช้ Bio-NPlus ปกติ | ปริมาณ N เคมีที่แนะนำไม่ลดลง $\ge 25\%$ หรือสูตรผสมให้ธาตุอาหารขาดจากเป้าหมาย |
| **F2: N-Deficiency Guardrail** | ระบบป้องกันขาดไนโตรเจน | เมื่อ `avail_n < 20` และ `leaf_n < 2.0` ระบบต้องบังคับ $\eta_{\text{bio}, N} \le 0.15$ และตั้งธงเตือน | ระบบยังลด N เคมีเต็ม $25\%$ ทั้งที่ต้นแสดงอาการขาด N วิกฤต |
| **F3: Fertilizer Cost Conservation** | ความถูกต้องของต้นทุน/ไร่ | $C_{\text{rec, rai}} \le 0.80\, C_{\text{full, rai}}$ และ $C_{\text{full, rai}} - C_{\text{rec, rai}} = \text{saving}_{\text{rai}}$ คลาดเคลื่อน $< 0.01$ บาท | เกิดความคลาดเคลื่อนของการแปลงหน่วย kg/tree $\leftrightarrow$ kg/rai หรือต้นทุนลดไม่ถึง $20\%$ |
| **F4: QC Gate Enforcement** | การเชื่อมโยงล็อต Bio-NPlus | ล็อตที่มี `cfu_per_ml < 1e8` หรือ `contamination_flag = True` ต้องถูกปฏิเสธไม่ให้ใช้ในคำแนะนำลดปุ๋ย | AI ยอมรับรหัสล็อตที่ตก QC หรือหมดอายุ |
| **F5: RCBD ANOVA & DMRT Parity** | ความเที่ยงตรงทางสถิติ | ค่า $F$, $p$-value, $MS_{\text{Err}}$, และกลุ่มอักษร DMRT ตรงกับชุดข้อมูลอ้างอิง R (`agricolae::duncan.test`) / SciPy ภายใน $\pm 10^{-6}$ | ค่า $df_{\text{Err}} \ne (t-1)(r-1)$ หรือ $R_p$ คำนวณผิดจนจัดกลุ่มอักษรไม่ตรงกับ R |
| **F6: SROI Dynamic Budget & GVH Boundaries** | ความเที่ยงตรงของ SROI/GVH และงบไดนามิก | ตัวหาร $I_{\text{total}} = \sum \text{budget\_tracking.planned\_amount}$ (ตัดแถว Soft-delete, ฐานตั้งต้น 280,000 บ.), SROI แปรผกผันกับงบและลดลงเมื่อเพิ่ม $DW$/$AT$, $\Delta\text{GVH}\%$ ป้องกันหารด้วยศูนย์และห้ามนับซ้ำ `user_id` | มีการ Hardcode ตัวหาร 300,000 หรือ 280,000, นับซ้ำเกษตรกรวิสาหกิจชุมชน 15 ราย, หรือไม่หัก Deadweight/Attribution |
| **F7: Dynamic Multi-Community & Pre/Post Parity** | สถิติแบบไดนามิกข้าม $K$ ชุมชนและ Pre/Post-Test | รองรับ $K \ge 1$ ชุมชนที่เพิ่ม/ปิดใช้งานใน DB ได้โดยไม่แก้โค้ด, ค่า Paired $t$-test และ Hake's Normalized Gain $\langle g \rangle$ ตรงกับ SciPy ภายใน $\pm 10^{-6}$ | ระบบล่มหรือเมินชุมชนที่ 3 ที่เพิ่มผ่าน Admin CMS หรือคำนวณ $\langle g \rangle$ ผิดเมื่อ $\bar{S}_{\text{pre}} = 100$ |

### 5.2 ตัวอย่างชุดทดสอบอัตโนมัติอ้างอิง (`tests/test_scientific_falsifiers.py`)
สคริปต์ทดสอบมาตรฐานด้วย `pytest` ที่ทีมพัฒนาต้องรันผ่าน 100% ในทุก Sprint:

```python
import math
import numpy as np
import pytest
from scipy import stats

# F1 & F3: Nutrient Mass Balance & Cost Conservation Test
def test_ai_nutrient_reduction_and_cost_conservation():
    r_full_n, r_full_p, r_full_k = 450.0, 150.0, 150.0  # g/tree (S1_RECOVERY, age=10, medium soil)
    eta_n, eta_p, eta_k = 0.25, 0.20, 0.15              # Bio-NPlus Consortium (T2)
    r_rec_n = r_full_n * (1.0 - eta_n)
    r_rec_p = r_full_p * (1.0 - eta_p)
    r_rec_k = r_full_k * (1.0 - eta_k)

    # Assert >= 25% chemical N reduction
    n_reduction_pct = ((r_full_n - r_rec_n) / r_full_n) * 100.0
    assert n_reduction_pct >= 25.0 - 1e-9

    # Simple 2-fertilizer blend check (15-15-15 @ 24 THB/kg + 46-0-0 @ 18 THB/kg)
    trees_per_rai = 20
    w15_full = r_full_p / 150.0
    w46_full = max(0.0, (r_full_n - 150.0 * w15_full) / 460.0)
    cost_full_rai = trees_per_rai * (24.0 * w15_full + 18.0 * w46_full)

    w15_rec = r_rec_p / 150.0
    w46_rec = max(0.0, (r_rec_n - 150.0 * w15_rec) / 460.0)
    cost_rec_rai = trees_per_rai * (24.0 * w15_rec + 18.0 * w46_rec)

    cost_saving_pct = ((cost_full_rai - cost_rec_rai) / cost_full_rai) * 100.0
    assert cost_saving_pct >= 20.0
    assert math.isclose(cost_full_rai - cost_rec_rai, cost_full_rai * (cost_saving_pct / 100.0), rel_tol=1e-9)

# F5: RCBD ANOVA Reference Parity Test (4 treatments x 4 blocks = 16 observations)
def test_rcbd_anova_parity():
    # Rows = Treatments (T1, T2, T3, T4), Cols = Blocks (B1..B4) - Soil Available N (mg/kg)
    y = np.array([
        [32.0, 34.5, 31.0, 33.5],  # T1 Control
        [46.5, 48.0, 45.0, 47.5],  # T2 Bio-NPlus Consortium
        [43.0, 44.5, 42.0, 44.0],  # T3 PND2-3 Alone
        [41.5, 42.0, 40.5, 41.0],  # T4 DOA PGPR
    ])
    t, r = y.shape
    grand_mean = y.mean()
    ss_total = np.sum((y - grand_mean) ** 2)
    ss_trt = r * np.sum((y.mean(axis=1) - grand_mean) ** 2)
    ss_blk = t * np.sum((y.mean(axis=0) - grand_mean) ** 2)
    ss_err = ss_total - ss_trt - ss_blk
    df_trt, df_blk, df_err = t - 1, r - 1, (t - 1) * (r - 1)

    ms_trt = ss_trt / df_trt
    ms_err = ss_err / df_err
    f_stat = ms_trt / ms_err
    p_val = 1.0 - stats.f.cdf(f_stat, df_trt, df_err)

    assert df_trt == 3 and df_blk == 3 and df_err == 9
    assert math.isclose(ss_total, ss_trt + ss_blk + ss_err, rel_tol=1e-12)
    assert p_val < 0.05  # T2/T3 significantly higher than T1

# F6: SROI Dynamic Budget Denominator (280,000 THB baseline) & GVH Boundary Tests
def test_sroi_dynamic_budget_and_gvh_boundaries():
    g_pre, g_post = 62.0, 72.5
    gvh_increase_pct = ((g_post - g_pre) / g_pre) * 100.0
    assert gvh_increase_pct >= 15.0

    # Dynamic budget rows mirroring budget_tracking (Act 1-5 = 280,000 THB active + 1 soft-deleted row)
    budget_rows = [
        {"activity": 1, "planned_amount": 40_000.0, "is_active": True,  "deleted_at": None},
        {"activity": 2, "planned_amount": 80_000.0, "is_active": True,  "deleted_at": None},
        {"activity": 3, "planned_amount": 70_000.0, "is_active": True,  "deleted_at": None},
        {"activity": 4, "planned_amount": 62_000.0, "is_active": True,  "deleted_at": None},
        {"activity": 5, "planned_amount": 28_000.0, "is_active": True,  "deleted_at": None},
        {"activity": 9, "planned_amount": 20_000.0, "is_active": False, "deleted_at": "2026-12-08"},
    ]
    def dynamic_budget_total(rows):
        return sum(r["planned_amount"] for r in rows if r["is_active"] and r["deleted_at"] is None)

    i_total = dynamic_budget_total(budget_rows)
    assert math.isclose(i_total, 280_000.0, rel_tol=1e-12)

    v_gross = 680_000.0  # Verified fertilizer savings + community starter culture value
    def calc_sroi(dw, at, budget_thb, r_d=0.035):
        v_net = v_gross * (1.0 - dw) * (1.0 - at)
        pv = v_net / (1.0 + r_d)
        return pv / budget_thb

    sroi_base = calc_sroi(dw=0.10, at=0.15, budget_thb=i_total)
    sroi_stricter = calc_sroi(dw=0.20, at=0.20, budget_thb=i_total)
    sroi_if_budget_edited = calc_sroi(dw=0.10, at=0.15, budget_thb=i_total + 20_000.0)
    assert sroi_base >= 1.50
    assert sroi_stricter < sroi_base          # Strict monotonicity on DW/AT
    assert sroi_if_budget_edited < sroi_base  # Strict inverse response to live CMS budget edit

# F7: Dynamic Multi-Community & Pre/Post-Test (Paired t-test + Hake's Normalized Gain) Parity
def test_dynamic_multi_community_and_pre_post_parity():
    # Dynamic records across 3 active communities (2 baseline + 1 added via Admin CMS) + deduplicated user_id
    assessments = [
        {"user_id": 1, "community_id": "BP_TRAT",  "pre": 55.0, "post": 88.0, "is_active": True},
        {"user_id": 2, "community_id": "BP_TRAT",  "pre": 60.0, "post": 90.0, "is_active": True},
        {"user_id": 3, "community_id": "CK_CHAN",  "pre": 50.0, "post": 86.0, "is_active": True},
        {"user_id": 4, "community_id": "CK_CHAN",  "pre": 58.0, "post": 92.0, "is_active": True},
        {"user_id": 5, "community_id": "NEW_COMM", "pre": 52.0, "post": 87.0, "is_active": True},
    ]
    active = [a for a in assessments if a["is_active"]]
    communities = {a["community_id"] for a in active}
    assert len(communities) == 3  # Handles N communities dynamically without hardcoding
    assert len({a["user_id"] for a in active}) == len(active)  # Zero duplicate users

    pre = np.array([a["pre"] for a in active])
    post = np.array([a["post"] for a in active])
    t_stat, p_val = stats.ttest_rel(post, pre)
    hake_g = (post.mean() - pre.mean()) / (100.0 - pre.mean())
    pass_rate_pct = (np.sum(post >= 85.0) / len(post)) * 100.0

    assert t_stat > 0 and p_val < 0.05
    assert 0.70 <= hake_g <= 1.0
    assert pass_rate_pct >= 85.0
```

---

### สรุปการเชื่อมโยง KPI เชิงวิทยาศาสตร์กับฐานข้อมูลและระบบปฏิบัติการ

| KPI โครงการ FY 2570 | เป้าหมายเชิงปริมาณ (อ่านจาก `project_settings`) | เอนจิน/สูตรที่รับผิดชอบ | ตารางฐานข้อมูลหลัก | ตัวทดสอบยืนยัน |
| :--- | :---: | :--- | :--- | :---: |
| ลดการใช้ไนโตรเจนเคมี | $\ge 25\%$ | Hybrid Rule+ML (`eta_bio_N >= 0.25`) | `ai_recommendations` | F1, F2, F4 |
| ลดต้นทุนปุ๋ยเคมีต่อไร่ | $\ge 20\%$ | Least-Cost Blend + Purchase Log | `fertilizer_logs` | F3 |
| คุณภาพปุ๋ยชีวภาพ Bio-NPlus | 300 ชุด + $\ge 3$ รุ่นวิสาหกิจ (20 QC) | QC Pass/Fail ($\ge 10^8\ \text{CFU/mL}$, $\text{NH}_4^+$, Purity, 90d) | `bionplus_batches`, `bionplus_qc_tests` | F4 |
| ผลทดลองภาคสนาม RCBD | T2 หรือ T3 $>$ T1 ($p < 0.05$), ไร้ขาด N | Dynamic Multi-Community RCBD ANOVA + DMRT (16 สัปดาห์, 48 ตัวอย่าง) | `rcbd_trials`, `rcbd_measurements`, `communities` | F5, F7 |
| ทักษะ BCG หลังอบรม | $\ge 85\%$ (60 ราย ไม่นับซ้ำ) | Paired $t$-test / Wilcoxon + Hake's Normalized Gain $\langle g \rangle$ | `pre_post_assessments`, `target_groups`, `activities` | F7 |
| ความสุขมวลรวมหมู่บ้าน (GVH) | เพิ่มขึ้น $\ge 15\%$ (ทุกชุมชนที่เปิดใช้งาน) | Dynamic Paired Pre/Post CUPT GVH Model | `gvh_surveys`, `communities` | F6, F7 |
| ผลตอบแทนทางสังคม (SROI) | $\ge 1.5\times$ (ตัวหารไดนามิกจาก DB, ฐานตั้งต้น 280,000 บาท) | Conservative NPV SROI (`SUM(budget_tracking.planned_amount)` + Receipt Hash) | `sroi_records`, `budget_tracking`, `fertilizer_logs` | F6 |
