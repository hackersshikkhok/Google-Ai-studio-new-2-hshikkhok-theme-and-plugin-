<?php
/**
 * Template Name: Advisory & Consultation Hub
 * Description: Cyber defense advisory board, 1-on-1 mentorship & expert consultation booking.
 * Package: HackersShikkhok Theme
 */

declare(strict_types=1);

get_header();
?>
<main id="primary" class="hs-advisory-page" style="background:var(--hs-bg); color:var(--hs-text-main); min-height:100vh; padding:40px 20px;">
    <div style="margin:0 auto; max-width:1200px;">
        <!-- Header -->
        <div style="text-align:center; margin-bottom:50px;">
            <div style="display:inline-block; padding:6px 16px; border-radius:9999px; background:var(--hs-platform-academy-soft); border:1px solid var(--hs-platform-academy); color:var(--hs-platform-academy); font-size:12px; font-weight:800; text-transform:uppercase; letter-spacing:1px; margin-bottom:15px;">
                💡 Strategic Advisory &amp; Cyber Mentorship
            </div>
            <h1 style="font-size:36px; font-weight:900; color:var(--hs-text-main); margin-bottom:15px;">
                HackersShikkhok Advisory &amp; Consultation Council
            </h1>
            <p style="font-size:16px; color:var(--hs-text-muted); max-width:750px; margin:0 auto; line-height:1.7;">
                Connect with principal security architects, defensive engineers, and industry leaders for one-on-one career guidance, infrastructure threat modeling, and research consultation.
            </p>
        </div>

        <!-- 3 Pillars Grid -->
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 280px), 1fr)); gap:24px; margin-bottom:50px;">
            <!-- Pillar 1 -->
            <div style="background:var(--hs-card-bg); border:1px solid var(--hs-border-line); border-radius:16px; padding:28px; box-shadow:var(--hs-shadow-card);">
                <div style="font-size:30px; margin-bottom:12px;">👨‍💻</div>
                <h3 style="font-size:18px; font-weight:800; color:var(--hs-platform-tools); margin-bottom:10px;">Student &amp; Practitioner Mentorship</h3>
                <p style="font-size:13px; color:var(--hs-text-muted); line-height:1.6; margin-bottom:15px;">
                    Accelerate your trajectory from novice to seasoned white-hat defender. Receive tailored roadmaps, hands-on CTF debriefs, and certification guidance.
                </p>
                <div style="font-size:12px; color:var(--hs-text-muted);">• Portfolio Review · Bug Bounty Strategies · Career Blueprint</div>
            </div>

            <!-- Pillar 2 -->
            <div style="background:var(--hs-card-bg); border:1px solid var(--hs-border-line); border-radius:16px; padding:28px; box-shadow:var(--hs-shadow-card);">
                <div style="font-size:30px; margin-bottom:12px;">🏢</div>
                <h3 style="font-size:18px; font-weight:800; color:var(--hs-platform-academy); margin-bottom:10px;">Startup &amp; Enterprise Security Advisory</h3>
                <p style="font-size:13px; color:var(--hs-text-muted); line-height:1.6; margin-bottom:15px;">
                    Prior to launching your fintech, SaaS, or e-commerce platform, conduct proactive architectural threat modeling, cloud posture auditing, and compliance verification.
                </p>
                <div style="font-size:12px; color:var(--hs-text-muted);">• Virtual CISO · Security Policy Framework · Zero-Trust Review</div>
            </div>

            <!-- Pillar 3 -->
            <div style="background:var(--hs-card-bg); border:1px solid var(--hs-border-line); border-radius:16px; padding:28px; box-shadow:var(--hs-shadow-card);">
                <div style="font-size:30px; margin-bottom:12px;">🤝</div>
                <h3 style="font-size:18px; font-weight:800; color:var(--hs-accent-red); margin-bottom:10px;">Join as a Faculty Advisor or Researcher</h3>
                <p style="font-size:13px; color:var(--hs-text-muted); line-height:1.6; margin-bottom:15px;">
                    Industry veterans and security researchers are invited to contribute curriculum modules, lead live lab simulations, and mentor the next cohort of engineers.
                </p>
                <div style="font-size:12px; color:var(--hs-text-muted);">• Global Community Reach · Research Co-Authoring · Keynote Opportunities</div>
            </div>
        </div>

        <!-- Consultation Booking Form -->
        <div style="background:var(--hs-card-bg); border:1px solid var(--hs-border-line); border-radius:20px; padding:35px; max-width:800px; margin:0 auto; box-shadow:var(--hs-shadow-card);">
            <h3 style="font-size:22px; font-weight:800; color:var(--hs-text-main); margin-bottom:10px; text-align:center;">
                📝 Request an Expert Consultation Session
            </h3>
            <p style="font-size:13px; color:var(--hs-text-muted); text-align:center; margin-bottom:25px;">
                Complete the brief form below. Our senior cybersecurity advisory council responds within 24 business hours.
            </p>

            <form action="mailto:support@hackersshikkhok.com" method="post" enctype="text/plain" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 240px), 1fr)); gap:16px;">
                <div>
                    <label style="display:block; font-size:12px; color:var(--hs-text-main); font-weight:600; margin-bottom:6px;">Your Name *</label>
                    <input type="text" name="name" required placeholder="e.g. Alex Morgan" style="width:100%; box-sizing:border-box; padding:10px 14px; background:var(--hs-bg); border:1px solid var(--hs-border-line); border-radius:8px; color:var(--hs-text-main); font-size:13px;">
                </div>
                <div>
                    <label style="display:block; font-size:12px; color:var(--hs-text-main); font-weight:600; margin-bottom:6px;">Email Address *</label>
                    <input type="email" name="email" required placeholder="alex@domain.com" style="width:100%; box-sizing:border-box; padding:10px 14px; background:var(--hs-bg); border:1px solid var(--hs-border-line); border-radius:8px; color:var(--hs-text-main); font-size:13px;">
                </div>
                <div>
                    <label style="display:block; font-size:12px; color:var(--hs-text-main); font-weight:600; margin-bottom:6px;">Phone / Signal Handle</label>
                    <input type="text" name="phone" placeholder="+1 (555) 019-2834" style="width:100%; box-sizing:border-box; padding:10px 14px; background:var(--hs-bg); border:1px solid var(--hs-border-line); border-radius:8px; color:var(--hs-text-main); font-size:13px;">
                </div>
                <div>
                    <label style="display:block; font-size:12px; color:var(--hs-text-main); font-weight:600; margin-bottom:6px;">Consultation Category *</label>
                    <select name="category" style="width:100%; box-sizing:border-box; padding:10px 14px; background:var(--hs-bg); border:1px solid var(--hs-border-line); border-radius:8px; color:var(--hs-text-main); font-size:13px;">
                        <option value="student_career">Career Roadmap &amp; Mentorship</option>
                        <option value="enterprise_audit">Enterprise Cyber Architecture Audit</option>
                        <option value="wp_malware">WordPress Defense &amp; Hardening</option>
                        <option value="join_advisor">Join Faculty Advisory Board</option>
                    </select>
                </div>
                <div style="grid-column:1 / -1;">
                    <label style="display:block; font-size:12px; color:var(--hs-text-main); font-weight:600; margin-bottom:6px;">Specific Challenge or Scope *</label>
                    <textarea name="message" rows="4" required placeholder="Briefly describe your objectives, architecture scope, or key questions..." style="width:100%; box-sizing:border-box; padding:10px 14px; background:var(--hs-bg); border:1px solid var(--hs-border-line); border-radius:8px; color:var(--hs-text-main); font-size:13px;"></textarea>
                </div>
                <div style="grid-column:1 / -1; margin-top:10px;">
                    <button type="submit" style="width:100%; padding:12px; background:linear-gradient(to right, var(--hs-accent-primary), var(--hs-platform-academy)); border:none; border-radius:8px; color:#FFFFFF; font-weight:800; font-size:14px; cursor:pointer;">
                        🚀 Submit Consultation Request
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>
<?php get_footer(); ?>
