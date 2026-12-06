# Bangladeshi patient behaviour, connectivity and digital payments (clinic booking + e-prescription SaaS)

Note: figures come from search-result summaries of press coverage; most pages were not opened in full (two fetches returned HTTP 402). Several articles carry 2026 dates. Verify key numbers against the primary publication (BTRC, BBS, Bangladesh Bank) before external use.

## 1. Mobile and internet penetration, coverage, speeds, power

### Takeaway

About 190M mobile subscriptions and about 135M internet subscribers, almost all of them mobile data. BBS surveys show a large rural-urban gap (about 44% vs 76% individual internet use), and rural load-shedding is a documented risk to tower uptime.

### Cited Findings

- June 2025: 188.45M mobile subscribers; 133.61M internet subscribers (119.29M mobile internet, 14.32M ISP/PSTN) — [Wikipedia summarising BTRC](https://en.wikipedia.org/wiki/Internet_in_Bangladesh)
- Mobile subscriptions peaked Aug 2025 at 18.85 crore, then fell; internet subscriptions fell from 13.60 crore (Jul 2025) to 12.90 crore (Jan 2026) — [Daily Star](https://www.thedailystar.net/business/economy/news/internet-subscriber-base-shrinks-70-lakh-6-months-4128611); [Financial Express](https://thefinancialexpress.com.bd/trade/internet-subscriptions-see-major-drop-mobile-usage-also-down)
- End June 2026: 135.94M internet subscribers, 189.83M active mobile; 120.84M of internet via mobile — [Prothom Alo/BTRC reporting](https://en.prothomalo.com/sports/football/bqcsv75rbv). Oct 2026 BSS report: mobile internet 122.26M, broadband (ISP/PSTN) 15.40M — [BSS](https://www.bssnews.net/special-stories/435476)
- BTRC subscriber counts rely on activity in a trailing window (as stated by the search summary), so counts fluctuate with SIM activity, and multi-SIM ownership inflates them. Not verified at the primary source.
- BBS ICT survey 2024-25: individual internet use rural 43.6% vs urban 75.7% (32.1 pt gap); 98.9% of households have a mobile phone; 72.7% have a smartphone — [Daily Star](https://tds-images.thedailystar.net/business/economy/news/rural-areas-lag-behind-digital-divide-persists-4153326) (snippet only)
- BBS quarterly: internet use rose to 59.2% from 55% (age 5+); household smartphone access 75.1% in Q4 FY2025-26; 57.4% of households with internet in Jan-Mar 2026 — [Dhaka Tribune](https://www.dhakatribune.com/bangladesh/415972/bbs-survey-over-57%25-of-bangladeshi-households-now); [Daily Star](https://thedailystar.net/news/technology/news/mobile-phone-use-reaches-896-bangladesh-bbs-4278021)
- BBS 2022 survey: 48.2% said internet is too expensive — [Daily Star](https://www.thedailystar.net/node/3207726)
- GSMA State of Mobile Internet Connectivity 2024: mobile internet usage 43% urban vs 27% rural; illiteracy blocks 28% urban / 19% rural; smartphone cost a barrier for 8% urban / 11% rural — [GSMA](https://www.gsma.com/about-us/regions/asia-pacific/gsma_resources/bangladesh-digital-inclusion/) (as summarised by search; the 2021 report put the usage gap at 67%)
- Ookla median mobile download: Jan 2025 23.85 Mbps (rank 108), Mar 24.59 Mbps (rank 112), Oct 20.66 Mbps (rank 111 of 142; year not confirmed) — [TBS](https://www.tbsnews.net/bangladesh/telecom/bangladesh-slips-112-mobile-internet-index-838471); [Financial Express](https://thefinancialexpress.com.bd/national/bd-ranks-112th-in-terms-of-mobile-internet-speed-performance). Feb 2026 rank 91st of 103 per World Bank Atlas — [Financial Express](https://thefinancialexpress.com.bd/national/bangladesh-ranks-91st-in-mobile-internet-speed-says-wb)
- 5G: limited commercial rollout by Robi and Grameenphone from 1 Sep 2025; 5G handsets 4.74% of Oct 2025 local output — [Daily Star](https://www.thedailystar.net/business/news/5g-handset-production-hits-1-lakh-again-amid-rollout-4066181)
- Power: tower batteries typically last 4-6 hours; rural load-shedding reported at 8-10 h/day in a fuel-crisis period; only about 25% of towers have fixed generators; BTRC convened talks over outages (reports mostly 2026) — [Dhaka Tribune](https://www.dhakatribune.com/opinion/longform/409378/powering-telecom-the-hidden-cost-of-bangladesh-s); [TBS](https://www.tbsnews.net/bangladesh/power-crisis-deepens-rural-areas-face-hours-long-load-shedding-1513056); [Daily Star](https://tds-images.thedailystar.net/business/economy/news/mobile-signals-weaken-blackouts-fuel-shortages-spread-4157316). Teletalk: about 40% of towers fail after 1h outage (older) — [Daily Star](https://www.thedailystar.net/business/economy/news/teletalk-hamstrung-weak-power-backup-3568976)

### Inferences

- Design for 20-25 Mbps median mobile and patchy rural connectivity: small payloads, offline-tolerant forms, retry/queue, SMS fallback.
- Clinic reception may lose power/network for hours; the product should degrade gracefully (cached queue, print-ready prescription).
- Rural patients are roughly 30 points less likely to be online, so phone/SMS/assistant-mediated booking must remain a first-class path.

### Gaps

- No 3G/4G population coverage percentages found (BTRC page not opened). No 2025-specific load-shedding source (all results 2026). Ookla annual 2025 median not found.

## 2. Device mix

### Takeaway

Smartphones are in about 73-75% of households, but feature phones still account for roughly half of handset supply, and the grey market is large; plan for low-end Android and for patients with only basic phones.

### Cited Findings

- Locally assembled handsets: feature phones 69% in 2024; 61.21% in Oct 2025; smartphones 49.04% in Sep 2026 (up from 30.71% in June) — [BSS](https://www.bssnews.net/news/446267); [Daily Star](https://www.thedailystar.net/node/3883506)
- IDC Q3 2025: feature phones 53.5% of shipments — [IDC](https://www.idc.com/?p=103512) (via search summary)
- Grey market claimed near 40% of smartphone market; NEIR only partly implemented — [Daily Sun](https://www.daily-sun.com/other/838292/value-for-money-redefines-bangladesh-s-smartphone-market)
- Household smartphone access 72.7% (2024-25) and 75.1% (FY25-26 Q4) — see section 1 sources.

### Inferences

- Local-assembly share is a production metric, not an installed base, and household access does not equal individual ownership (women, elderly, rural likely lower).
- Android dominance, RAM and price tier were not sourced; assume budget Android and keep the web app lightweight.

### Gaps

- No sourced Android/iOS share, typical RAM, or price tier. No data on clinic desktop/laptop usage.

## 3. How patients book doctors; language; digital literacy

### Takeaway

No rigorous survey on booking channels was found. Evidence suggests online health services have low usage because of skills and trust gaps, and Facebook/Messenger is the dominant digital channel.

### Cited Findings

- TBS: awareness of online health services is growing but usage remains low due to limited technical skills and trust issues — [TBS](https://www.tbsnews.net/supplement/how-digital-hospitals-and-telehealth-are-transforming-healthcare-bangladesh-1272171)
- AmarDoctor uses text and voice to serve users with limited technical skills; Daktarbhai, Neeramoy, DocTime offer online booking/consultation; a DocTime review complains of failed calls — [App Store DocTime](https://apps.apple.com/us/app/doctime/id1586295223)
- Rural icddr,b Chakaria survey (2012-13): only 2% of care-seekers used mobile phones for care; appointment-making about 11.8% of phone uses — [FHS Research Brief 6](https://www.gov.uk/research-for-development-outputs/fhs-bangladesh-research-brief-6-knowledge-of-attitude-towards-and-use-of-mhealth-services-in-chakaria-bangladesh) (dated)
- NapoleonCat Dec 2025: 73.39M Facebook users (40.6% of population), 68.63M Messenger users — [NapoleonCat](https://stats.napoleoncat.com/messenger-users-in-bangladesh/2025/12/). DataReportal Jan 2025: 60.0M social media user identities — [DataReportal](https://datareportal.com/reports/digital-2025-bangladesh) (the two sources are not directly comparable)

### Inferences

- Phone-call serial booking, chamber assistants and walk-ins very likely remain dominant (consistent with the above but not directly sourced). A Facebook/Messenger-friendly booking link and a receptionist-operated flow are plausible adoption paths.
- Bangla-first UI, numerals and voice/phone fallback follow from the literacy barrier (28% urban / 19% rural cite illiteracy per GSMA).

### Gaps

- No sourced share of patients booking via phone, assistant, walk-in, Facebook, WhatsApp or IMO. No WhatsApp/IMO data. No Bangla-preference survey. No receptionist digital literacy data.

## 4. SMS for businesses

### Takeaway

Bulk SMS costs roughly Tk 0.15-0.40 non-masking and Tk 0.50-0.65 masking per SMS at retail; the BTRC wholesale floor is Tk 0.19.

### Cited Findings

- BTRC floor Tk 0.19 per SMS for operator-to-aggregator bulk sales (2025 directive, excl. VAT); previously as low as Tk 0.01 — [Samena Council summary](https://samenacouncil.org/samena_daily_news?news=83169)
- Retail: non-masking about 0.23-0.40, masking about 0.50-0.64 (Alpha SMS) — [sms.net.bd](https://sms.net.bd/Pricing); Automas from 0.24 — [Automas](https://sms.automas.com.bd/); ServerBD claims 0.15 non-masking / 0.20 masking (vendor claim) — [ServerBD](https://serverbd.net/sms-server-bangladesh)
- Business SMS must route through a BTRC-authorised A2P aggregator; promotional messages face sending-hour limits and NDNC filtering; two-way SMS needs a different architecture — [Telerivet](https://www.telerivet.com/blog/bangladesh-sms-compliance-btrc-masking)

### Inferences

- Appointment reminders cost about Tk 0.3-0.65 each; per-clinic SMS credit pass-through is feasible. Transactional OTP/reminder should use masked sender IDs for trust.

### Gaps

- Exact masking registration requirements and fees not sourced. Retail prices are vendor listings, which may be outdated.

## 5. Mobile financial services and gateways

### Takeaway

MFS is mass-market (about 24 crore registered accounts, nearly Tk 6,000 crore per day), led by bKash and Nagad; gateways charge about 1.85-3.5% and need trade licence/TIN/bank account.

### Cited Findings

- Registered MFS accounts 24 crore (Feb 2025), more than the population; 2025 daily average Tk 5,883 crore; 14 licensed providers; bKash 4.20 crore active users and about 1M merchants; Nagad claims 2.82 crore users; Rocket draws on DBBL base of about 4 crore — [Daily Star](https://www.thedailystar.net/business/news/tk-6000cr-moves-daily-not-every-wallet-winning-4220811)
- Bangladesh Bank, Aug 2025: 146.46M accounts reported (69.87M urban, 76.60M rural); Oct 2025 monthly: 678.63M transactions, Tk 1.58 trillion; Nagad did not submit data Mar 2025-Feb 2026, so totals are understated — [Financial Express](https://thefinancialexpress.com.bd/economy/bangladesh/mfs-transactions-maintain-rising-trend-in-oct-25); [Financial Express](https://thefinancialexpress.com.bd/economy/bangladesh/mfs-transactions-rebound-in-aug)
- Cash-out fee Tk 12.99-18.50 per Tk 1,000 (versus about Tk 29 to receive Tk 10,000 via a bank) — [Daily Star](https://www.thedailystar.net/business/news/tk-6000cr-moves-daily-not-every-wallet-winning-4220811)
- Bangla QR / NPSB merchant discount rate 1% incl. VAT (reports conflict on whether floor or cap); earlier 0.7% for micro merchants — [TBS](https://www.tbsnews.net/economy/banking/bb-caps-npsb-merchant-charge-1-boost-cashless-transactions-1477456); [Dhaka Tribune](https://www.dhakatribune.com/business/414987/mandatory-bangla-qr-irks-merchants-over-1%25-fee)
- SSLCommerz: setup about Tk 25,500 plus 2.5% per transaction (3.5% Amex), from a third-party summary — [Medium blog](https://medium.com/@sharminakter.digitalmarketer/best-12-online-payment-gateways-in-bangladesh-fa2cd3fa995a). aamarPay: setup Tk 5,000-20,000, cards about 2.5-3.25%, wallets about 1.85-2.1% (blogs). ShurjoPay onboarding docs: trade licence, TIN, business bank account, NID — [ShurjoPay](https://shurjopay.com.bd/) (official)
- Global Findex 2025: South Asia has the largest gender gaps in digital payments; Bangladesh-specific figures not extracted — [World Bank](https://thedocs.worldbank.org/en/doc/be6615202d1f08a25855c8ac2d615122-0050012025/related/Global-Findex-2025-figure-list.pdf)

### Inferences

- A solo doctor or small chamber often lacks a trade licence or business account, so a pure gateway is hard. Support a manual "pay to number then enter TrxID" or mark-as-paid flow plus cash at the desk, with gateway as optional for licensed clinics.
- Gateway fees (about 2-3%) are higher than Bangla QR (1%); suggest merchant-QR for clinics.

### Gaps

- Send Money vs merchant Payment share, Rocket/Upay user counts, bKash merchant fee rates, card usage stats, and official SSLCommerz/aamarPay fee schedules and document lists not found.

## 6. Trust: fake doctors, privacy, cash

### Takeaway

Fake-doctor and health-scam content is widespread on social media; a new data protection ordinance classes health data as sensitive. Cash preference was not quantified.

### Cited Findings

- Fake doctors and unregistered supplements sold via Facebook/TikTok; AI deepfakes of trusted figures promote unapproved medicines (Dec 2026) — [Dhaka Tribune](https://www.dhakatribune.com/opinion/op-ed/424535/the-miracle-cure-in-your-facebook-feed-is-killing); [Newsgram](https://www.newsgram.com/bangladesh/2026/12/04/ai-deepfake-trusted-figures-promote-medicine)
- BMDC registrar (2013): fake doctors forge real doctors' registration numbers; many registered doctors omit numbers on prescriptions — [Dhaka Tribune](https://www.dhakatribune.com/uncategorized/2013/06/23/patients-cheated-by-specialist-doctors) (dated)
- Personal Data Protection Ordinance 2025 (cabinet approved 9 Oct 2025; gazetted Nov 2025 per reports): health data is sensitive; confidential/restricted data stored in Bangladesh; cross-border transfer restricted; enforced by National Data Governance Authority — [Daily Star](https://www.thedailystar.net/tech-startup/news/bangladeshs-personal-data-protection-ordinance-2025-key-takeaways-4015401); [TBS](https://www.tbsnews.net/node/1281356); [Mahbub Law](https://mahbub-law.com/key-highlights-of-the-personal-data-protection-ordinance-2025-for-businesses). Critics flag executive powers — [Prothom Alo](https://en.prothomalo.com/bangladesh/ikh9acxpg5)

### Inferences

- Show BMDC/BDS registration number and verification status on doctor profiles and prescriptions (QR verify) to build trust; host data in-country; keep consent and audit trails.

### Gaps

- No survey data on cash preference or privacy concern among patients; no confirmed public BMDC lookup; health-data processing exceptions under the ordinance not verified from the gazette text.
