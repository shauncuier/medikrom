# Bangladesh regulation relevant to a clinic SaaS (patient records + e-prescriptions)

Research date: 2026-12-07. Not legal advice. Mostly secondary sources (news, vendor guides). I could not reach primary gazette texts for most items, so every status below should be confirmed with Bangladesh counsel and bdlaws.minlaw.gov.bd.

## Data protection (PDPO), data localisation, consent, health data

### Takeaway

Bangladesh now has a comprehensive data protection law, the Personal Data Protection Ordinance 2025, amended in Feb 2026. It treats health data as sensitive (explicit consent, heightened security). Localisation was narrowed in 2026 to "restricted personal data" and Critical Information Infrastructure (CII), but how "restricted" applies to health data is unclear. Whether the ordinance has been ratified by parliament is unconfirmed.

### Cited Findings

- Cabinet approved the Personal Data Protection Ordinance (PDPO) on 9 Oct 2025; a Daily Star article of 21 Oct 2025 says it was awaiting gazette. Applies to entities processing personal data in Bangladesh and foreign entities handling data of Bangladeshi citizens. — [Daily Star](https://www.thedailystar.net/tech-startup/news/bangladeshs-personal-data-protection-ordinance-2025-key-takeaways-4015401)
- Digital Policy Alert records it as Ordinance No. 61 of 2025, issued by the President around 6 Nov 2025 (secondary tracker; a Privacy Laws article instead says "promulgated 9 October 2025" - dates conflict). — [Digital Policy Alert](https://digitalpolicyalert.org/event/38600-president-implemented-personal-data-protection-ordinance-2025-ordinance-no-61-of-2025); [Privacy Laws & Business](https://www.privacylaws.com/reports-gateway/articles/int201/int201bangladesh/)
- Per Privacy Laws, it came into force immediately except section 23 (Chief Data Officer) and sections 31-46 (complaints and offences); the 2026 amendment changed sections 29(7)(b) and 48. The Daily Star (Oct 2025) instead said some sections take effect 18 months after gazette. Conflicting. — [Privacy Laws & Business](https://www.privacylaws.com/reports-gateway/articles/int201/int201bangladesh/); [Daily Star](https://www.thedailystar.net/tech-startup/news/bangladeshs-personal-data-protection-ordinance-2025-key-takeaways-4015401)
- Health data is listed as sensitive personal data; processing needs explicit consent and heightened security. Consent must be informed, explicit, specific, freely given, withdrawable; children need parent/guardian consent. — [Daily Star](https://www.thedailystar.net/tech-startup/news/bangladeshs-personal-data-protection-ordinance-2025-key-takeaways-4015401)
- Breach notification to the regulator (National Data Governance Authority, NDGA, under the National Data Governance Ordinance 2025), DPO appointment, and cross-border transfer only to destinations with "equivalent protection" (undefined) are part of the original text. — [Daily Star](https://www.thedailystar.net/tech-startup/news/bangladeshs-personal-data-protection-ordinance-2025-key-takeaways-4015401)
- Original penalties: up to 7 years' prison and/or fine up to BDT 20 lakh, with officer liability. — [Daily Star](https://www.thedailystar.net/tech-startup/news/bangladeshs-personal-data-protection-ordinance-2025-key-takeaways-4015401)
- Personal Data Protection (Amendment) Ordinance 2026 (Ordinance No. 23 of 2026), notified 5 Feb 2026, effective immediately. Section 48 amended so offences are fine-only (no imprisonment). Localisation: at least one synchronised real-time copy of cloud-stored data must be kept in Bangladesh for CII data and "restricted personal data". — [Digibanglatech](https://digibanglatech.news/166721); [Digital Policy Alert](https://digitalpolicyalert.org/event/38601-president-implemented-personal-data-protection-amendment-ordinance-2026-ordinance-no-23-of-2026)
- A TBS opinion piece says fines can reach 5% of annual turnover, localisation limited to critical sectors it names as banking and healthcare, and the regulator reports to the Prime Minister's Office; broad undefined state exemptions (s.24). Single opinion source, treat cautiously. — [TBS News](https://www.tbsnews.net/node/1416106)
- Daily Star reports "restricted personal data" may include critical health-related information or data the government designates as restricted; localisation otherwise largely removed for tech companies. — [Daily Star](https://www.thedailystar.net/news/data-frontiers-where-does-bangladesh-fit-the-global-privacy-debate-4085556) (as summarised by search result; page not fetched)
- Parliament: a former Special Assistant to the Chief Adviser said six ordinances (including PDPO 2025, PDPO Amendment 2026, National Data Management Ordinance 2025) were adopted by parliament, four as laws; which four is not stated. — [Digibanglatech](https://digibanglatech.news/173569)

### Inferences

- A clinic SaaS storing patient records is a data fiduciary/processor handling sensitive data; plan for explicit consent capture, breach reporting, DPO/contact point, and keeping at least a synchronised copy in Bangladesh (hosting in-country or a local replica is the safe design until counsel confirms health data is not "restricted").
- Legal status is "ordinance (possibly converted to law)"; do not assume repeal or stability.

### Gaps

- Primary gazette text not read; exact definition of "restricted personal data" and whether general patient records fall in it; final parliamentary status of PDPO and amendment; sections in force; NDGA rules/regulations (none found); fine amounts under amended s.48.

## Cyber Security law history

### Takeaway

Digital Security Act 2018 -> Cyber Security Act 2023 -> Cyber Security Ordinance 2025 (May 2025) -> Cyber Security Act 2026 (passed by parliament April 2026, amended mid-2026). Mostly relevant for hacking/data-offence exposure, not directly for clinics.

### Cited Findings

- Interim government repealed the Cyber Security Act 2023 and issued the Cyber Security Ordinance 2025 (gazette around 21-22 May 2025), omitting nine contentious sections (21, 24-29, 31, 34). — [Daily Star](https://www.thedailystar.net/tech-startup/news/govt-repeals-cyber-security-act-new-cyber-security-ordnance-issued-3900681); [Prothom Alo](https://en.prothomalo.com/bangladesh/government/5gj5obvmuw)
- Parliament passed the Cyber Security Bill 2026 on 10 Apr 2026 (per Digibanglatech; another result says 30 April), repealing the 2025 ordinance. — [Digibanglatech](https://digibanglatech.news/173569)
- A Cyber Security (Amendment) Bill 2026 passed around 30 Jun 2026, dropping the online-gambling section (gambling moved to a separate Gambling Prevention law, 1 Jul 2026). — [Financial Express](https://thefinancialexpress.com.bd/sci-tech/bangladesh-amends-cybersecurity-law-drops-online-gambling-clause); official text listed at [bdlaws](https://bdlaws.minlaw.gov.bd/act-1710.html) (not read)

### Inferences

- Digital Security Act 2018 is not covered by a source here; its replacement chain is from background knowledge, unverified in this session.

### Gaps

- Exact gazette dates for 2026 Act/amendment; text of CII provisions affecting health sector.

## Doctor registration (BMDC), advertising, telemedicine, prescription format

### Takeaway

BMDC registration is the licence to practise and BMDC has a public online search (captcha-protected). I found no verified BMDC rule texts on advertising, prescription format or registration number on prescriptions. Telemedicine guidelines exist (2020). Generic-name prescribing is NOT legally mandated.

### Cited Findings

- BMDC site has a public registration search page (captcha-protected). — [BMDC](https://www.bmdc.org.bd/search-mats)
- A comparative review says Bangladesh issued telemedicine guidelines in 2020, permitting telemedicine in emergencies where in-person care isn't feasible. Secondary: platform/consumer pages state BMDC guidance requires BMDC-registered doctors and accepts prior records. — [search result summary, BIRDEM journal / PMC](https://pmc.ncbi.nlm.nih.gov/articles/PMC10518689); [BIRDEM](https://banglajol.info/index.php/BIRDEM/article/view/50971/36262)
- Jan 2017 High Court directed health secretary and BMDC registrar to issue a circular on legible/typed prescriptions and issued a rule on generic names; implementation unclear. 2024 commentary says no legal framework mandates generic prescribing. — [Daily Star](https://www.thedailystar.net/node/1342969); [TBS](https://www.tbsnews.net/node/893096); [Daily Star](https://www.thedailystar.net/news/bangladesh/news/prescribe-generic-names-medicine-3618711)

### Inferences

- Printed/typed e-prescriptions help meet the legibility direction; including doctor name, BMDC number, and generic name is best practice, not verified as legally mandatory.
- Verifying BMDC numbers via scraping a captcha site is risky; prefer manual/admin verification or ask BMDC for an API.

### Gaps

- BMDC advertising/code-of-conduct text (searches returned only Indian NMC rules; not Bangladesh); BMDC 2020 telemedicine guideline PDF not read; formal prescription-format requirements; BMDC Act 2010 text.

## E-prescription validity, digital signature, pharmacy acceptance

### Takeaway

No DGHS/DGDA rule found that expressly validates or prohibits e-prescriptions or pharmacy acceptance. General e-signature law (ICT Act 2006) applies; only CCA-licensed certifying authorities issue valid digital signature certificates.

### Cited Findings

- ICT Act 2006 s.7 lets a digital signature satisfy a signature requirement; s.36 allows only CCA-licensed Certifying Authorities to issue certificates; DocuSign/Adobe Sign aren't CCA-licensed; s.11 lets agencies decline digital formats; Evidence Act s.47A added 2022. — [Mahbub & Company](https://mahbub-law.com/bridging-efficiency-and-enforceability-the-legal-standing-of-e-signature-platforms-in-bangladesh); [LegalSeba](https://legalseba.com/bd-articles/?p=1555); [Adobe](https://helpx.adobe.com/legal/esignatures/regulations/bangladesh.html)
- DGHS publishes an informative (non-binding) Core FHIR guide with a MedicationRequest profile, and a Digital Health Strategy 2023-2027 / eHealth standards and interoperability framework. — [DGHS FHIR](https://fhir.dghs.gov.bd/core/StructureDefinition-bd-medication-request.html); [DGHS eHealth standards](https://old.dghs.gov.bd/index.php/en/e-health/ehealth-standards)

### Inferences

- Practical acceptance by pharmacies is custom-based; printed prescription bearing doctor identity is lowest-risk. Legally robust digital signing would need CCA-licensed certificates, impractical for most clinics.

### Gaps

- No pharmacy-acceptance rule found; no DGHS/DGDA circular on e-prescriptions; controlled-drug prescribing rules (Narcotics law) not researched.

## DGDA: drug registration, database, promotion, antibiotics/OTC

### Takeaway

Registered drugs carry DAR numbers; a DGHS FHIR code system mirrors the DGDA registry (~39,196 entries). A Drug and Cosmetics Act 2023 exists. Little verified on promotion/price display or antibiotic/OTC rules.

### Cited Findings

- DGHS FHIR code system "dgda-drug-registry" keyed by DAR number and trade name; ~39,196 entries. — [BD Core FHIR](https://fhir.dghs.gov.bd/core/CodeSystem-dgda-drug-registry.html)
- DGDA registration form asks for generic name (INN where available). — [DGDA form](https://bangladeshtradeportal.gov.bd/kcfinder/upload/files/Application%20Form%20for%20the%20Registration%20of%20Drugs.pdf)
- A "Drug and Cosmetics Act, 2023" is listed among DGDA documents; provisions not read. — [Medex downloads](https://medex.com.bd/index.php/downloads)

### Inferences

- Third-party drug lists (e.g. Medex) are not official; licensing/reuse terms of any drug database must be checked.

### Gaps

- DGDA public search availability/terms; price display and drug promotion rules; antibiotic/OTC rules; Drug and Cosmetics Act 2023 content and commencement.

## Clinic licensing, digital health strategy

### Takeaway

Private clinics and labs remain governed by the 1982 Ordinance. A draft Health Care and Safety Ordinance 2024 would repeal it and require registration for digital medical platforms; status after 2024 unconfirmed.

### Cited Findings

- Draft Health Care and Safety Ordinance 2024 (posted Sept 2024) would repeal the 1982 Ordinance and say no medical service/consultation may be provided via digital platforms without registration. — [EPI News](https://epinews.emphnet.net/en/news/new-healthcare-ordinance-to-include-digital-medical-services)
- Daily Star reported (2025) government drafting 2 laws to protect patients and healthcare workers. — [Daily Star](https://online-d11.thedailystar.net/news/bangladesh/news/govt-drafts-2-laws-protect-patients-healthcare-workers-4013331) (not fetched)
- 1982 Ordinance text on bdlaws. — [bdlaws](https://bdlaws.minlaw.gov.bd/act-print-620.html)

### Inferences

- If enacted, a platform registration requirement could directly cover telemedicine features of the SaaS.

### Gaps

- Whether the draft was enacted by late 2026; SHR interoperability obligations on private vendors.

## SMS/telecom and payments/tax

### Takeaway

Business SMS must go through BTRC-authorised aggregators; masking (alphanumeric) vs non-masking routes; promotional SMS restricted by DND. VAT 15% on SaaS generally cited; details unverified.

### Cited Findings

- Business SMS routed via BTRC-listed A2P aggregators; promotional via non-masking subject to hours/DND filtering; misclassifying promo as transactional risks suspension (vendor guide). — [Telerivet](https://www.telerivet.com/blog/bangladesh-sms-compliance-btrc-masking)
- BTRC fined top operators Tk 5 lakh each for >3 promotional SMS/day (date unclear). — [Developing Telecoms](https://developingtelecoms.com/telecom-business/telecom-regulation/17490-bangladesh-telcos-fined-over-promotional-sms-limits.html)
- SaaS taxed at 15% VAT including non-resident suppliers; registration triggers and local agent requirement conflict across vendor guides. — [Stripe](https://docs.stripe.com/tax/supported-countries/asia-pacific/bangladesh); [Grant Thornton](https://www.grantthornton.global/en/insights/indirect-tax-guide/indirect-tax---Bangladesh/); [Anrok](https://www.anrok.com/vat-software-digital-services/bangladesh)

### Inferences

- Appointment reminders are transactional/service SMS; keep marketing separate.

### Gaps

- BTRC primary directive; trade licence and e-commerce guideline requirements (Digital Commerce Operation Guidelines) not researched; Bangladesh Bank payment rules not researched.
