<?php
defined('BASEPATH') OR exit('No direct script access allowed');
?>
<main class="mx-auto max-w-3xl px-4 py-12 sm:px-6 lg:px-8">
    <h1 class="text-3xl font-bold tracking-tight text-white">Privacy Policy</h1>
    <p class="mt-2 text-sm text-slate-400">Version 2026-12-04 · Effective December 4, 2026</p>

    <section class="prose prose-invert mt-8 max-w-none">
        <h2 class="text-xl font-semibold text-white">1. Data we collect</h2>
        <ul class="mt-2 list-disc pl-6 text-slate-300">
            <li><strong>Account:</strong> email, display name, username, profile photo, business accounts, and the devices you use.</li>
            <li><strong>Identity verification (optional):</strong> document type (ID card/e-KTP or driver’s license), document number, name, date of birth, document photo, and a selfie holding the document.</li>
            <li><strong>Driver/courier business verification:</strong> vehicle registration (STNK), vehicle photo with the plate visible, a selfie with the vehicle, and the plate number.</li>
            <li><strong>Services:</strong> messages, media, contacts, orders, reviews, calls (including technical diagnostics), and notifications.</li>
            <li><strong>Location:</strong> only when you enable location sharing. We also check for signs of fake location (mock GPS) to keep orders safe.</li>
        </ul>

        <h2 class="mt-6 text-xl font-semibold text-white">2. Purposes of processing</h2>
        <ul class="mt-2 list-disc pl-6 text-slate-300">
            <li>Providing chat, calls, maps, posting, and ordering.</li>
            <li>Verifying identities and business accounts so one person cannot hold many accounts.</li>
            <li>Preventing fraud: order distances are computed on the server, distance manipulation is logged, fake locations can temporarily block drivers, and drivers can report mismatched destinations.</li>
            <li>Displaying verified badges and maintaining trust between users.</li>
        </ul>
        <p class="mt-2 text-slate-300">Identity and vehicle documents are <strong>not</strong> used for marketing, face model training, or shared with other users.</p>

        <h2 class="mt-6 text-xl font-semibold text-white">3. Legal basis</h2>
        <p class="mt-2 text-slate-300">Verification is optional and processed based on your <strong>explicit consent</strong> when submitting a request. Other services are processed to perform the agreement, comply with legal obligations, and pursue legitimate security interests. You can withdraw consent at any time.</p>

        <h2 class="mt-6 text-xl font-semibold text-white">4. AI screening</h2>
        <p class="mt-2 text-slate-300">To speed up review, documents may be sent to an AI service provider configured by the operator (for example a vision model provider via API). AI only provides a <strong>preliminary recommendation</strong>: unclear results still go to a human admin, and the final decision can be changed by an admin. We do not use documents to train models. Providers may process data outside Indonesia under their own policies; contact us below if you want information about the currently active provider.</p>

        <h2 class="mt-6 text-xl font-semibold text-white">5. Retention period</h2>
        <ul class="mt-2 list-disc pl-6 text-slate-300">
            <li><strong>Identity documents:</strong> automatically deleted within <strong>90 days</strong> after approval, <strong>30 days</strong> after rejection, or <strong>180 days</strong> while pending.</li>
            <li><strong>Business verification documents (STNK, vehicle photo, selfie):</strong> same rules, <strong>90/30/180 days</strong>, then files are deleted and only verification status remains.</li>
            <li>Full ID/document numbers are removed after review; only hashes and masked numbers are retained.</li>
            <li>Verification status, audit logs (including which admin opened documents), and decision history are kept while the account is active.</li>
            <li>Call diagnostics are technical and deleted periodically (7 days by default, maximum 90 days).</li>
        </ul>

        <h2 class="mt-6 text-xl font-semibold text-white">6. Who can see them</h2>
        <p class="mt-2 text-slate-300">Documents can only be viewed by you and authorized admins. Every document view is recorded in an audit log. Documents are never available at public URLs and their links require an admin session.</p>

        <h2 class="mt-6 text-xl font-semibold text-white">7. Location &amp; order safety</h2>
        <p class="mt-2 text-slate-300">Location is used to show what is nearby and run orders. The app sends mock-location flags, accuracy, speed, and heading. The system can flag abnormal locations and block a driver/courier account from receiving orders for <strong>24 hours</strong>. Order distance and duration are computed on the server, not by the app. Location is not sold or shared for advertising.</p>

        <h2 class="mt-6 text-xl font-semibold text-white">8. Security</h2>
        <p class="mt-2 text-slate-300">We use private storage, ID number encryption, restricted admin access, audit logging, and automatic document deletion. Nevertheless, no system is 100% secure.</p>

        <h2 class="mt-6 text-xl font-semibold text-white">9. Your rights</h2>
        <p class="mt-2 text-slate-300">You have the right to access, correct, and delete data, withdraw consent, and file a complaint. Use the <strong>Withdraw consent &amp; delete data</strong> button on the Identity Verification screen for identity data, or contact us for business verification documents. Withdrawing consent deletes the related documents and badges.</p>

        <h2 class="mt-6 text-xl font-semibold text-white">10. Data breaches</h2>
        <p class="mt-2 text-slate-300">If a personal data breach occurs, we will notify you and the relevant authorities within at most 3×24 hours in line with the Personal Data Protection Law.</p>

        <h2 class="mt-6 text-xl font-semibold text-white">11. Children</h2>
        <p class="mt-2 text-slate-300">This service is not intended for children below the age allowed by local law without parent/guardian consent.</p>

        <h2 class="mt-6 text-xl font-semibold text-white">12. Changes</h2>
        <p class="mt-2 text-slate-300">Policy changes will be announced on this page and, if material, in the app. If the version changes, new consent will be requested when you submit your next verification.</p>

        <h2 class="mt-6 text-xl font-semibold text-white">13. Contact &amp; agreements</h2>
        <p class="mt-2 text-slate-300">Questions or data subject rights requests: <a class="text-emerald-700 underline" href="mailto:privacy@ckamal.com">privacy@ckamal.com</a>. Use of the service is also subject to the <a class="text-emerald-700 underline" href="/terms">Terms &amp; Conditions</a>, <a class="text-emerald-700 underline" href="/refund">Refund Policy</a>, and <a class="text-emerald-700 underline" href="/product-policy">Product Policy</a>.</p>

        <hr class="my-8 border-white/10">
        <h2 class="text-xl font-semibold text-white">English summary</h2>
        <p class="mt-2 text-sm text-slate-300">We process your identity document (ID card or driver’s license) and selfie only to verify your identity, and your vehicle registration (STNK), vehicle photo with plate, and selfie with the vehicle to verify a driver/courier business account. Processing is based on your explicit consent and is optional. An AI provider configured by the operator may pre-screen the documents; unclear results go to a human admin and the AI never trains models on your data. Identity and business documents are deleted within 90 days after approval, 30 days after rejection, or 180 days while pending. Only you and authorised admins can view documents, and every view is audited. We also detect mock GPS locations, may block a driver from accepting orders for 24 hours, and compute order distance on the server. You may access, correct, delete or withdraw consent at any time. Contact privacy@ckamal.com. The Indonesian text above governs.</p>
    </section>
</main>
