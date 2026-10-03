import { computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';

// Pure formatting helpers, usable without a component.
export const usd = (n) => '$' + Math.round(n).toLocaleString('en-US');
export const num = (n) => Number(n).toLocaleString('en-US');
export const plural = (n, one, many = one + 's') => n + ' ' + (n === 1 ? one : many);

// Duration strings mix units and ranges ("4 years", "1-2 years",
// "8-18 months"), so parse the unit and use the range midpoint.
export function yearsNum(d) {
    const raw = String(d?.years || '');
    const nums = (raw.match(/\d+(?:\.\d+)?/g) || []).map(Number);
    if (!nums.length) return 4;
    const mid = nums.reduce((a, b) => a + b, 0) / nums.length;
    return /month/i.test(raw) ? mid / 12 : mid;
}

export function milesBetween(a, b) {
    const R = 3958.8;
    const rad = (d) => (d * Math.PI) / 180;
    const dLat = rad(b.lat - a.lat);
    const dLon = rad(b.lon - a.lon);
    const h = Math.sin(dLat / 2) ** 2 + Math.cos(rad(a.lat)) * Math.cos(rad(b.lat)) * Math.sin(dLon / 2) ** 2;
    return Math.round(R * 2 * Math.asin(Math.sqrt(h)));
}

/**
 * Everything the pages need to read the shared catalog and the signed-in
 * student's account: lookups, pay and cost lines, distances, and the save /
 * plan actions that write back to Laravel.
 */
export function useFlorida() {
    const page = usePage();
    const catalog = computed(() => page.props.catalog);
    const account = computed(() => page.props.account);
    const signedIn = computed(() => !!account.value);

    const colleges = computed(() => catalog.value.colleges);
    const degrees = computed(() => catalog.value.degrees);
    const careers = computed(() => catalog.value.careers);
    const sectors = computed(() => catalog.value.sectors);

    const byId = (list) => computed(() => Object.fromEntries(list.value.map((x) => [x.id, x])));
    const collegeMap = byId(colleges);
    const degreeMap = byId(degrees);
    const careerMap = byId(careers);

    const college = (id) => collegeMap.value[id];
    const degree = (id) => degreeMap.value[id];
    const career = (id) => careerMap.value[id];

    const sector = (c) =>
        sectors.value[c?.type] || { label: '', short: '', color: '#0f7d80', tint: '#ecefef', control: 'Public' };
    const isPrivate = (c) => sector(c).control === 'Private';

    const degreesFor = (careerId) => degrees.value.filter((d) => d.careers.includes(careerId));
    const degreesAt = (collegeId) => degrees.value.filter((d) => d.colleges.includes(collegeId));
    const careersOf = (d) => d.careers.map(career).filter(Boolean);
    const collegesOf = (d) => d.colleges.map(college).filter(Boolean);

    // one career's own spread, e.g. "$59,100–$110,300"
    const careerPay = (c) => (c ? usd(c.payLow) + '–' + usd(c.payHigh) : '');
    // the widest range across every job a degree leads to
    const payLow = (d) => Math.min(...careersOf(d).map((c) => c.payLow));
    const payHigh = (d) => Math.max(...careersOf(d).map((c) => c.payHigh));
    const payLine = (d) => (careersOf(d).length ? usd(payLow(d)) + '–' + usd(payHigh(d)) : '');
    const jobTitles = (d) => careersOf(d).map((c) => c.title).join(', ');

    const tuitionLabel = (c) => (isPrivate(c) ? 'Tuition (sticker)' : 'In-state tuition');
    const costParagraph = (c) =>
        isPrivate(c)
            ? usd(c.tuition) +
              ' a year is the published sticker price, before aid. Private universities discount heavily — most students pay well under it, so ask this school for a personalised estimate before you rule it out. Bright Futures can be used here, but it covers a much smaller share than at a public campus.'
            : usd(c.tuition) +
              ' a year in tuition for Florida residents, before housing and books. Bright Futures can cover most or all of that tuition line.';
    const admitParagraph = (c) => {
        const base = c.admit + '. Nothing here is a cutoff — every campus admits students who are outside its averages';
        return isPrivate(c)
            ? base + ', and private universities weigh essays, interviews and recommendations more heavily than the state schools do.'
            : base + ', and a Florida College System transfer is a guaranteed second door into any state university.';
    };

    function costLine(d) {
        const yrs = yearsNum(d);
        const cols = collegesOf(d);
        const pub = cols.filter((c) => !isPrivate(c)).map((c) => c.tuition).filter(Boolean);
        const priv = cols.filter((c) => isPrivate(c)).map((c) => c.tuition).filter(Boolean);
        const range = (arr) => {
            const lo = Math.min(...arr);
            const hi = Math.max(...arr);
            return lo === hi ? usd(lo) : usd(lo) + '–' + usd(hi);
        };
        const parts = [];
        if (pub.length) {
            const avg = pub.reduce((a, b) => a + b, 0) / pub.length;
            const money = (n) => usd(Math.round((avg * n) / 100) * 100);
            // "2 or 4 years" is two separate credentials, not a range — a
            // blended total would match neither, so quote both routes
            const dual = String(d.years).match(/(\d+)\s*or\s*(\d+)/i);
            if (dual) {
                parts.push(
                    'At the public campuses, in-state tuition runs ' + range(pub) + ' a year — about ' +
                        money(Number(dual[1])) + ' for the ' + dual[1] + '-year associate route, or about ' +
                        money(Number(dual[2])) + ' if you carry on to the bachelor’s. Bright Futures or Florida Prepaid can cover most of either.',
                );
            } else if (yrs < 1) {
                parts.push(
                    'At the public campuses, tuition works out to about ' + money(yrs) +
                        ' for the whole program at in-state rates — the cheapest route on this site.',
                );
            } else {
                parts.push(
                    'At the public campuses, in-state tuition runs ' + range(pub) + ' a year — roughly ' + money(yrs) +
                        ' in tuition across the whole degree, and Bright Futures or Florida Prepaid can cover most of it.',
                );
            }
        }
        if (priv.length) {
            parts.push(
                'The private options on this list post ' + range(priv) +
                    ' a year as a sticker price, but they discount heavily, so ask each one what you would actually pay before ruling it out.',
            );
        }
        return d.years + ' full-time. ' + parts.join(' ');
    }

    function related(d) {
        const pool = degrees.value.filter((x) => x.id !== d.id);
        const score = (x) => (x.field === d.field ? 2 : 0) + x.careers.filter((c) => d.careers.includes(c)).length * 3;
        const ranked = pool.map((x) => ({ x, s: score(x) })).filter((o) => o.s > 0).sort((a, b) => b.s - a.s);
        if (ranked.length >= 4) return ranked.slice(0, 4).map((o) => o.x);
        // fall back to degrees you can study at the same campuses
        const seen = new Set(ranked.map((o) => o.x.id));
        const overlap = (x) => x.colleges.filter((id) => d.colleges.includes(id)).length;
        const filler = pool.filter((x) => !seen.has(x.id) && overlap(x) > 0).sort((a, b) => overlap(b) - overlap(a));
        return ranked.map((o) => o.x).concat(filler).slice(0, 4);
    }

    // ——— the signed-in student ———
    const home = computed(() => account.value?.home ?? null);
    const milesFromHome = (c) => (home.value ? milesBetween(home.value, c) : 0);
    function driveLine(c) {
        const mi = milesFromHome(c);
        if (mi < 25) return mi + ' mi from home — you could live at home';
        if (mi < 90) return mi + ' mi from home — an easy weekend drive';
        if (mi < 200) return mi + ' mi from home — a few hours away';
        return mi + ' mi from home — far enough to feel like moving out';
    }

    const isSavedCollege = (id) => !!account.value?.savedColleges.includes(id);
    const isSavedDegree = (id) => !!account.value?.savedDegrees.includes(id);
    const planDegree = computed(() => degree(account.value?.planDegree));

    const quiet = { preserveScroll: true, preserveState: true };
    // signed out, Laravel parks the pick and sends them to register
    const toggleSaveCollege = (id) => router.post(`/saved/colleges/${id}`, {}, quiet);
    const toggleSaveDegree = (id) => router.post(`/saved/degrees/${id}`, {}, quiet);
    const togglePlan = (id) =>
        router.put('/plan', { degree: account.value?.planDegree === id ? null : id }, quiet);

    return {
        catalog, account, signedIn, colleges, degrees, careers, sectors,
        college, degree, career, sector, isPrivate,
        degreesFor, degreesAt, careersOf, collegesOf,
        careerPay, payLow, payHigh, payLine, jobTitles,
        tuitionLabel, costParagraph, admitParagraph, costLine, related,
        home, milesFromHome, driveLine,
        isSavedCollege, isSavedDegree, planDegree,
        toggleSaveCollege, toggleSaveDegree, togglePlan,
    };
}
