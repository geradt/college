<script setup>
import { Link } from '@inertiajs/vue3';
import LegalPage from '@/Components/LegalPage.vue';

defineProps({ legal: { type: Object, required: true } });
</script>

<template>
    <LegalPage title="Terms of Use" :updated="legal.updated">
        <template #summary>
            <ul>
                <li>{{ legal.site }} is free. You need to be {{ legal.min_age }} or older to make an account.</li>
                <li>Our facts come from public sources and can be out of date. Always check with the college.</li>
                <li>We aren't connected to any college, and using the site doesn't get you admitted anywhere.</li>
                <li>Be honest, keep your password to yourself, and don't try to break the site.</li>
            </ul>
        </template>

        <h2>Agreeing to these terms</h2>
        <p>
            {{ legal.site }} is run by {{ legal.operator }}, a Florida limited liability company ("we" and "us"). By using the site you agree to these terms and to
            our <Link href="/privacy">Privacy Policy</Link>. If you don't agree, please don't use the site.
        </p>

        <h2>Who can use it</h2>
        <p>
            Anyone can browse. To make an account you must be {{ legal.min_age }} or older. If you're under 18, please go over
            these terms with a parent or guardian.
        </p>

        <h2>Your account</h2>
        <ul>
            <li>Give your real name and an email address you use.</li>
            <li>Keep your password private. You're responsible for what happens under your account.</li>
            <li>One account per person.</li>
            <li>
                You can delete your account at any time in <Link href="/settings">Settings</Link>. We may close an account
                that breaks these terms.
            </li>
        </ul>

        <h2>About the information on the site</h2>
        <p>
            Tuition, pay, admission rates, deadlines, program details and the rest come from public sources, such as federal
            education and labor data and the colleges' own websites. We work to keep them accurate, but they can be
            incomplete or out of date, and pay figures are estimates. Where we don't know something, the site says
            "Unknown".
        </p>
        <p>
            <strong>Always confirm costs, requirements and deadlines with the college before you decide or apply.</strong>
            The site is a starting point for exploring, not professional advice, and it doesn't promise admission, aid or a
            job.
        </p>
        <p>
            {{ legal.site }} isn't affiliated with, endorsed by or paid by any college or university. College names belong to
            their schools and are used only to identify them.
        </p>

        <h2>Using the site fairly</h2>
        <p>Please don't:</p>
        <ul>
            <li>Try to get into accounts, data or parts of the site that aren't yours.</li>
            <li>Disrupt the site, overload it, or copy it in bulk with automated tools.</li>
            <li>Use the site to break the law or to bother other people.</li>
        </ul>

        <h2>Our content and photos</h2>
        <p>
            The site's design, writing and code belong to {{ legal.operator }}. You're welcome to use the site for your own
            college and career planning. Campus photos belong to their photographers or to the colleges and are used under
            their licences or with permission. See <Link href="/credits">photo credits</Link> for each one.
        </p>

        <h2>No warranty</h2>
        <p>
            We provide the site "as is". We don't guarantee it will always be available, error-free or accurate, to the
            extent the law allows.
        </p>

        <h2>Limit of liability</h2>
        <p>
            To the extent the law allows, {{ legal.operator }} isn't liable for losses that come from using the site or relying
            on its information, including a missed deadline or a decision based on a figure that turned out to be wrong.
            The site is free, and our total liability to you is limited to $100.
        </p>

        <h2>Changes</h2>
        <p>
            We may update these terms. When we do, we will change the date at the top, and for important changes we will
            tell you by email or on the site first. If you keep using the site after a change, you accept the new terms.
        </p>

        <h2>Florida law</h2>
        <p>These terms are governed by the laws of the State of Florida, where {{ legal.operator }} is based.</p>

        <h2>Contact</h2>
        <p>
            {{ legal.operator }}<br />
            <a :href="`mailto:${legal.email}`">{{ legal.email }}</a>
        </p>
    </LegalPage>
</template>
