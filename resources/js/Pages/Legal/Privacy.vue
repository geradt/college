<script setup>
import { Link } from '@inertiajs/vue3';
import LegalPage from '@/Components/LegalPage.vue';

defineProps({ legal: { type: Object, required: true } });
</script>

<template>
    <LegalPage title="Privacy Policy" :updated="legal.updated">
        <template #summary>
            <ul>
                <li>You can look around without an account. We only ask for information when you make one.</li>
                <li>We keep what you need to save your work: your name, email, high school, and what you save.</li>
                <li>We never sell your information, show you ads, or share it with colleges.</li>
                <li>You have to be {{ legal.min_age }} or older to make an account.</li>
                <li>You can delete your account in Settings whenever you want, and it's gone right away.</li>
            </ul>
        </template>

        <h2>Who we are</h2>
        <p>
            {{ legal.site }} is run by {{ legal.operator }} ("we" and "us"). It helps Florida students explore careers, the
            degrees that lead to them, and the colleges that offer those degrees. This policy explains what we collect, why,
            and what you can do about it. If you have a question, email
            <a :href="`mailto:${legal.email}`">{{ legal.email }}</a>.
        </p>

        <h2>What we collect</h2>
        <p><strong>When you make an account,</strong> you give us:</p>
        <ul>
            <li>Your first and last name and your email address.</li>
            <li>A password. We store it scrambled (hashed), so nobody here can read it.</li>
            <li>Your high school, so we can measure how far each campus is from home.</li>
            <li>Your graduating class, if you choose to give it.</li>
        </ul>
        <p><strong>When you use your account,</strong> we keep:</p>
        <ul>
            <li>The colleges and degrees you save.</li>
            <li>The degree you pick for your plan, and the plan steps you tick off.</li>
            <li>Your email choices from Settings.</li>
            <li>The date you agreed to these terms.</li>
        </ul>
        <p><strong>Automatically,</strong> like almost every website:</p>
        <ul>
            <li>
                Your IP address and browser type, stored with your sign-in session so we can keep you signed in and spot
                break-in attempts.
            </li>
            <li>Server logs of errors and requests, which we use to fix problems and keep the site secure.</li>
        </ul>
        <p>
            We don't ask for your birthday, phone number, address, grades, test scores or anything about your family. We
            don't use analytics or advertising trackers.
        </p>

        <h2>Cookies and storage</h2>
        <p>We use only the cookies the site needs to work:</p>
        <ul>
            <li>A session cookie that keeps you signed in while you browse.</li>
            <li>A "remember me" cookie so you stay signed in next time. Logging out removes it.</li>
            <li>A security cookie that stops other sites from submitting forms as you.</li>
        </ul>
        <p>
            The compare tray keeps the campuses you picked in your browser tab. It never reaches us, and it clears when you
            close the tab.
        </p>

        <h2>How we use it</h2>
        <ul>
            <li>To run your account: save your lists and plan, and measure distances from your school.</li>
            <li>To send the emails you turn on in Settings. Every email has a way to turn it off.</li>
            <li>To answer you when you write to us.</li>
            <li>To keep the site secure and working, and to fix what breaks.</li>
            <li>To see overall numbers, like how many students saved a given college, so we know what to improve.</li>
        </ul>

        <h2>Who we share it with</h2>
        <p>
            <strong>We never sell your information, and we never share it with colleges, high schools, advertisers or data
                brokers.</strong>
            A few companies help us run the site and handle information only to do that job for us:
        </p>
        <ul>
            <li>The company that hosts our servers and database.</li>
            <li>
                Amazon Web Services, which stores the campus photos. When your browser loads a photo, Amazon sees your IP
                address, as any web server would. Your account information isn't stored there.
            </li>
            <li>The service that delivers our emails, once we send them.</li>
        </ul>
        <p>
            A small number of people at {{ legal.operator }} can see account information to help you and fix problems. We would
            also share information if the law requires it, or to protect someone's safety. If {{ legal.operator }} or the site
            is ever sold, your information would go to the new owner under this same policy, and we would tell you first.
        </p>

        <h2>Age requirement</h2>
        <p>
            You must be {{ legal.min_age }} or older to make an account. Anyone can browse colleges, degrees and careers without
            one. If we learn that someone under {{ legal.min_age }} made an account, we delete it. If you're a parent and think
            that happened, email <a :href="`mailto:${legal.email}`">{{ legal.email }}</a>.
        </p>
        <p>
            Parents of students {{ legal.min_age }} to 17 can also email us to ask what we hold about their student, or to have
            the account deleted.
        </p>

        <h2>Your choices</h2>
        <ul>
            <li><strong>See and change your information</strong> in <Link href="/settings">Settings</Link>.</li>
            <li><strong>Turn emails on or off</strong> in Settings, or from the link in any email.</li>
            <li>
                <strong>Delete your account</strong> in Settings. Your account, saved lists and plan are deleted right away.
            </li>
            <li>
                <strong>Get a copy</strong> of what we hold about you by emailing
                <a :href="`mailto:${legal.email}`">{{ legal.email }}</a> from the address on your account.
            </li>
        </ul>

        <h2>How long we keep it</h2>
        <p>
            We keep your account until you delete it. Sign-in sessions end after a couple of hours of inactivity, and their
            records are cleared. Server logs are kept for no more than 30 days. Backup copies of the database are replaced within 30
            days, so deleted information leaves the backups within 30 days too.
        </p>

        <h2>Keeping it safe</h2>
        <p>
            The site only works over an encrypted connection (HTTPS), passwords are stored hashed, and only the people who
            run the site can reach the database. No system is perfectly secure. If something ever goes wrong that affects
            your information, we will tell you.
        </p>

        <h2>Changes to this policy</h2>
        <p>
            If we change this policy, we will update the date at the top. If a change is important, such as collecting
            something new, we will tell you by email or on the site before it takes effect.
        </p>

        <h2>Contact</h2>
        <p>
            {{ legal.operator }}<br />
            <a :href="`mailto:${legal.email}`">{{ legal.email }}</a>
        </p>
    </LegalPage>
</template>
