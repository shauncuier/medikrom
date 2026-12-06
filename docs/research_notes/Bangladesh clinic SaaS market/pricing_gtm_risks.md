# Bangladesh clinic/doctor SaaS: willingness to pay, go-to-market, and risks

Research date: 2026-12-07. About 14 tool calls. Evidence is thin on direct pricing and GTM; many findings come from search-result summaries or vendor listings. Treat prices as indicative.

## What do BD doctors/clinics currently pay for software, and is there SaaS adoption/subscription fatigue/piracy evidence?

### Takeaway

Published doctor-level BD software pricing is sparse. The one clear monthly data point is Hospify Pro at about Tk 999/month for a single doctor, up to Tk 20,000 for a hospital, with a 14-day trial. That is almost identical to DocFlow's Professional tier. Perpetual or one-off pricing and cheap custom builds are common. There is no survey data on SME subscription fatigue, only commentary that piracy is widespread.

### Cited Findings

- Hospify Pro (Flexify Ltd) plans run from about Tk 999/month for a single doctor to Tk 20,000/month for a hospital, with a 14-day free trial and no card required. This comes from a search-result summary; the GoodFirms page itself returned 403 when I tried to fetch it. — [Search summary citing GoodFirms](https://www.goodfirms.co/software/hospify-pro)
- Global Mediklaud (BD) is listed at $150/month for its Enterprise plan (HIS, LIS, RIS, IPD, OPD). — [SoftwareSuggest](https://www.softwaresuggest.com/global-mediklaud-bd)
- Bdtask HMS has a listing at $25 lifetime for a single user, which is a one-time price. — [SoftwareSuggest HMS list](https://www.softwaresuggest.com/hospital-management-software/bangladesh)
- BDStall marketplace listings show a hospital management system at Tk 50,000 one-time, and a full hospital suite at Tk 400,000 from one seller. — [BDStall](https://www.bdstall.com/details/hospital-management-software-system-19302)
- ServerBD says custom software starts at about Tk 50,000 for small management apps, with monthly maintenance plans from Tk 5,000/month. — [ServerBD](https://serverbd.net/software-development)
- One small local vendor's page lists a "Ready Software" plan starting at Tk 200/month with a 3-day trial. It is a Google Sites page, not an established vendor, so treat it as a low-end marker only. — [Google Sites listing](https://sites.google.com/view/fayezexcel/plans-pricing)
- A Financial Express piece (about 2020) argues most users in Bangladesh do not want legitimate software copies, citing firms running unlicensed ERP. It also says Bangladesh Bank forex controls make legitimate foreign purchases harder. — [Financial Express](https://today.thefinancialexpress.com.bd/print/why-need-for-piracy-free-digital-transformation-is-pressing-1604918798)
- A May 2026 Financial Express commentary says foreign enterprise software means upfront licence fees and recurring foreign-currency subscriptions, and that local SaaS vendors are reshaping this with taka-denominated subscriptions. It gives no adoption rates or named companies. — [Financial Express, 18 May 2026](https://today.thefinancialexpress.com.bd/print/building-bangladeshs-digital-engine-rise-of-domestic-enterprise-saas-1779030294)
- An IDLC article cites high monthly subscription fees as a reason some users avoid certain solutions. — [IDLC](https://idlc.com/mbr/article.php?id=561)
- A LightCastle piece (May 2026) says subscription software has lowered technology adoption barriers. — [LightCastle](https://lightcastlepartners.com/?p=37727)
- Doctor Koi (prescription software "Digital Rx") reported more than 900 active doctors writing over 350,000 digital prescriptions a month in an earlier report, and 1,450 onboarded doctors in a later one. The results do not say whether doctors pay. — [MobiHealthNews](https://www.mobihealthnews.com/news/asia/bangladeshi-startup-doctor-koi-scores-500000-seed-funding-prescription-writing-software), [TBS](https://www.tbsnews.net/node/155566)
- MIT Solve entry "Doctor Portal" self-reports over 100 Dhaka doctors using its practice-management software. This is self-reported. — [MIT Solve](https://solve.mit.edu/solutions/10722)

### Inferences

- Tk 999/month for a solo doctor is at market parity with Hospify Pro. Starter at Tk 499 undercuts it, but one-time options (Tk 50,000 HMS, $25 lifetime) mean a subscription needs a clear value story.
- A Tk 20,000 hospital ceiling at Hospify suggests Business at Tk 4,999 is cheap for clinics. There may be room to price larger tiers higher.
- Piracy and one-time purchase norms are plausible risks, but no SME-specific survey supports a size estimate.

### Gaps

- No data found on doctors' spending on assistants' salaries, domains/hosting, accounting software, or serial apps.
- No published prices for Doctor Koi, Doctorola or local accounting SaaS.
- The Mazumdar (2018) SME cloud-adoption thesis was not retrieved in full.
- I did not verify Hospify's page directly.

## B2B SaaS pricing benchmarks and payment collection in Bangladesh

### Takeaway

Local benchmarks found are limited (Tk 200 low end; Tk 999 to 20,000 for Hospify). Payment-rail evidence is weak: aggregators (SSLCommerz, AamarPay) are the common route, and recurring billing support is unverified.

### Cited Findings

- A direct bKash merchant account reportedly needs Bangladesh Bank approval, so businesses often use aggregators such as SSLCommerz, AamarPay or PhotonPay. — [PhotonPay](https://www.photonpay.com/hk/blog/article/payment-methods-in-Bangladesh)
- A Shopify partner guide claims SSLCommerz does not support recurring payments. This is third-party and unverified. — [CartDNA](https://cartdna.com/en/shopify-payment-methods/sslcommerz)
- A Laravel package offers one API across bKash, Nagad, Upay and SSLCommerz, including IPN webhooks. — [Packagist bd-payment-laravel](https://packagist.org/packages/amdadulhaq/bd-payment-laravel)
- PipraPay's WHMCS module advertises subscription cycles over bKash and Nagad. — [WHMCS marketplace](https://marketplace.whmcs.com/product/7907-piprapay-gateway)
- One blog lists wallet fees of about 1.5 to 2% for bKash and 1.15 to 1.25% for Nagad. Unverified. — [Photonpay blog](https://www.photonpay.com/hk/blog/article/payment-methods-in-Bangladesh)
- The Financial Express commentary says local SaaS vendors reduce forex exposure with taka pricing. — [Financial Express](https://today.thefinancialexpress.com.bd/print/building-bangladeshs-digital-engine-rise-of-domestic-enterprise-saas-1779030294)

### Inferences

- Design for manual or invoice-based renewal (pay by bKash/Nagad each month or annually, with reminders) rather than auto-debit, until recurring support is confirmed.
- Annual prepay discounts can reduce churn and reduce the per-transaction fee drag.

### Gaps

- No published Hishabee, local POS or accounting SaaS prices in BDT were found.
- Did not find evidence on field-agent cash collection.
- bKash and SSLCommerz recurring/tokenised billing needs checking against official developer docs.

## Go-to-market channels (MRs, associations, Facebook groups, colleges, partnerships)

### Takeaway

I found no sourced evidence of which channels worked for BD health-tech or B2B SaaS. Only vendor-reported adoption counts exist.

### Cited Findings

- Doctorola lists more than 7,000 doctors across 437 hospitals and centres in 58 districts, which suggests directory/appointment platforms have scaled via doctor listings. — [Daily Star](https://www.thedailystar.net/node/1348045)
- Doctor Koi's reported growth is from 900+ to 1,450 onboarded doctors, but the channel used was not retrieved (the TBS and MobiHealthNews fetch returned 403). — [TBS](https://www.tbsnews.net/node/155566)

### Inferences

- MR networks are the obvious distribution path because reps already visit chambers (see below), but sponsorship carries ethical risk.

### Gaps

- No evidence found on BMA or specialty-society partnerships, Facebook doctor groups, medical college channels, pharmacy partnerships, diagnostic chains, referral programmes, or conferences. A targeted follow-up is needed (for example Doctor Koi founder interviews, Future Startup, Praava, Pulse Tech).
- No CAC or sales-cycle figures found.

## Pharma influence and ethical/legal concerns

### Takeaway

Pharma-to-doctor inducements are widespread and effectively unregulated, and reps monitor prescriptions. A pharma-sponsored e-prescription tool would sit in a legally grey and reputationally risky area. I found no confirmed example of a pharma-sponsored e-prescription pad in BD.

### Cited Findings

- Sales reps wait outside clinics and some photograph prescriptions; reps have monthly prescription targets that affect bonuses; some doctors receive cash, overseas trips and personal expense help. — [UNB, 25 Feb 2025](https://unb.com.bd/category/Special/perks-for-prescriptions-a-growing-concern-in-bangladesh/154196)
- A former DGHS health secretary said no concrete legal framework bars gifts to doctors; a former drug administration director said a law is supposed to be passed but has not been. — [UNB, 25 Feb 2025](https://unb.com.bd/category/Special/perks-for-prescriptions-a-growing-concern-in-bangladesh/154196)
- Reported: some firms pay doctors Tk 5,000 to 10,000/month in rural areas. — [Daily Star](https://www.thedailystar.net/news-detail-173835)
- BMC Medical Ethics (2015): the top ten companies hold about 68% of the market, the 1994 Code of Pharmaceutical Marketing Practices has had little scrutiny, and companies start unethical practices while physicians sustain them. — [BMC Medical Ethics](https://link.springer.com/content/pdf/10.1186/s12910-015-0075-z.pdf)
- A professor describes doctors on company payrolls with reps photographing prescriptions to verify compliance. — [Ekushe Patrika via MRDI](https://mrdibd.org/wp-content/uploads/2023/08/2023-07-23_Ep-1_Cheques-cars-and-houses-for-doctors-ekushepatrika.com-Shariful-Rukon.pdf)
- A planned e-prescription product (ez-Scripts) mentions a collaboration with a pharma company, but it is a concept page and not confirmed. — [MIT Solve](https://solve.mit.edu/solutions/11124)

### Inferences

- Digital prescriptions give pharma a data channel that replaces photo-based monitoring; expect pharma to want sponsorship or data access. Declining that keeps patient-data and ethics risk low and can be a trust positioning.
- Patient data protection under BD law was not researched.

### Gaps

- No confirmed case of pharma-sponsored prescription software in Bangladesh.
- No BMDC rules on prescription data or advertising were found.

## Risks, failure stories, churn, funding winter, free competitors

### Takeaway

Funding collapsed in 2025 to 2026, but healthcare held up relatively well. No specific health-tech shutdown from the funding crunch was found; most evidence is general.

### Cited Findings

- Startup funding fell 95% year-on-year to $6m in H1 2026 (from $120m in H1 2025), 6 deals, 0% domestic money; healthcare took 26% of funding. — [Dhaka Tribune, 28 Jul 2026](https://www.dhakatribune.com/amp/business/416169/report-bangladesh-startup-funding-craters-95%25-to)
- Since 2013, $1.1bn has been deployed, 80% to late-stage deals. — [Dhaka Tribune](https://www.dhakatribune.com/amp/business/416169/report-bangladesh-startup-funding-craters-95%25-to)
- Sheba reportedly cut more than 300 jobs, to about 110 staff. — [Daily Star](https://online92.thedailystar.net/business/news/the-boom-over-how-bangladeshs-startups-hit-wall-4159786) (as summarised; not fully verified)
- Indian health-tech Pristyn Care exited Bangladesh less than a year after launch, citing political instability among other reasons. — [YourStory](https://ts.yourstory.com/2025/02/why-pristyn-care-exited-bangladesh)
- Pulse Tech (health-tech) gave Startup Bangladesh its first exit, with annualised revenue reported above $150m. — [Daily Star](https://www.thedailystar.net/business/economy/news/startup-bangladesh-sells-stake-pulse-tech-first-ever-exit-4240201)
- Arogga temporarily shut during the pandemic over sourcing problems, then rebuilt. — Search summary; see [Future Startup](https://futurestartup.com/?p=26318)
- Government supports: Tk 5 billion refinancing at max 4% interest and a new venture fund (April 2026). — Search summary of [Dhaka Tribune](https://www.dhakatribune.com/amp/business/404997/when-startup-dreams-hit-reality-check)
- Free patient-side apps exist, such as Robi's DigiCure BD. — [App Store](https://apps.apple.com/us/app/digicure-bd/id1605745544)

### Inferences

- Vendor survival risk matters to buyers; clinics may worry that a small SaaS will vanish with their records. Offer data export and clear continuity terms.
- The VC drought favours bootstrapped, revenue-first models; budget for cash-funded growth.

### Gaps

- No churn-rate or churn-reason data found for BD clinic software.
- No named shutdowns of BD clinic-software startups were found. Searches on Maya, Doctorola and Shukhee returned nothing.
- No trust-issue surveys for doctors.
- Pricing risk from free competitors was not quantified.
