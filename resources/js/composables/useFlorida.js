import { computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';

// A fact we couldn't find is null in the catalog. Pages show this word in its
// place rather than hiding the row, so students can see what we don't know.
export const UNKNOWN = 'Unknown';
const known = (n) => n !== null && n !== undefined;

// Pure formatting helpers, usable without a component.
export const usd = (n) => (known(n) ? '$' + Math.round(n).toLocaleString('en-US') : UNKNOWN);
export const num = (n) => (known(n) ? Number(n).toLocaleString('en-US') : UNKNOWN);
export const orUnknown = (v) => (known(v) && v !== '' ? v : UNKNOWN);
export const plural = (n, one, many = one + 's') => n + ' ' + (n === 1 ? one : many);

// Midpoint of a degree's length in years, from its month range; null when unknown.
export function yearsNum(d) {
    if (!known(d?.monthsMin) || !known(d?.monthsMax)) return null;
    return (d.monthsMin + d.monthsMax) / 2 / 12;
}

// "Very high demand", or Unknown when the career has no outlook.
export const outlookLabel = (c) => orUnknown(c?.outlook);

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
        sectors.value[c?.sector] || { label: '', short: '', color: '#0f7d80', tint: '#ecefef', control: 'public' };
    const isPrivate = (c) => sector(c).control === 'private';

    const degreesFor = (careerId) => degrees.value.filter((d) => d.careers.includes(careerId));
    const degreesAt = (collegeId) => degrees.value.filter((d) => d.colleges.includes(collegeId));
    const careersOf = (d) => d.careers.map(career).filter(Boolean);
    const collegesOf = (d) => d.colleges.map(college).filter(Boolean);

    // one career's own spread, e.g. "$59,100–$110,300". Where BLS has no
    // Florida wage the figure is national and says "(US)"; where it has
    // neither, say so rather than print $0.
    const hasPay = (c) => known(c?.payLow) && known(c?.payHigh);
    const usPay = (c) => c?.payArea === 'US';
    // real Florida annual figures: no national fallback, no hourly estimate
    const hasFloridaPay = (c) => hasPay(c) && !usPay(c) && !c.payHourly;
    // estimates from hourly pay round to the nearest $100 and say "est."
    const round100 = (n) => Math.round(n / 100) * 100;
    const careerPay = (c) => {
        if (!hasPay(c)) return 'Not published';
        const [lo, hi] = c.payHourly ? [round100(c.payLow), round100(c.payHigh)] : [c.payLow, c.payHigh];
        return usd(lo) + '–' + usd(hi) + (c.payHourly ? ' est.' : '') + (usPay(c) ? ' (US)' : '');
    };
    const hourly = (n) => '$' + (n / 2080).toFixed(2);
    // "in Florida" or "in the US", for a line that names where the pay is from
    const payWhere = (c) => (usPay(c) ? 'in the US' : 'in Florida');
    // the widest range across the jobs a degree leads to, Florida pay only so
    // a range never mixes the two
    const paid = (d) => careersOf(d).filter(hasFloridaPay);
    const payLow = (d) => (paid(d).length ? Math.min(...paid(d).map((c) => c.payLow)) : null);
    const payHigh = (d) => (paid(d).length ? Math.max(...paid(d).map((c) => c.payHigh)) : null);
    const payLine = (d) => (paid(d).length ? usd(payLow(d)) + '–' + usd(payHigh(d)) : UNKNOWN);
    const jobTitles = (d) => careersOf(d).map((c) => c.title).join(', ');

    // "Open admission", "Admit rate 23% · avg GPA 4.4", or Unknown parts.
    function admitLine(c) {
        if (c.openAdmission) return 'Open admission';
        const rate = known(c.admitRate) ? `Admit rate ${c.admitRate}%` : `Admit rate ${UNKNOWN.toLowerCase()}`;
        return known(c.avgGpa) ? `${rate} · avg GPA ${c.avgGpa.toFixed(2)}` : rate;
    }
    // SAT, ACT or CLT to apply. Open admission never needs one to get in.
    const testLine = (c) =>
        ({ required: 'Required', optional: 'Optional', not_required: 'Not needed' })[c.testPolicy] ?? UNKNOWN;
    const tuitionLine = (c) =>
        known(c.tuition) ? usd(c.tuition) + ' / year' + (c.tuitionYear ? ` (${c.tuitionYear})` : '') : UNKNOWN;

    const tuitionLabel = (c) => (isPrivate(c) ? 'Tuition (sticker)' : 'In-state tuition');
    const costParagraph = (c) =>
        !known(c.tuition)
            ? 'We couldn’t find a published tuition figure for this school. Its net price calculator will give you an estimate.'
            : isPrivate(c)
            ? usd(c.tuition) +
              ' a year is the published sticker price, before aid. Private universities discount heavily — most students pay well under it, so ask this school for a personalised estimate before you rule it out. Bright Futures can be used here, but it covers a much smaller share than at a public campus.'
            : usd(c.tuition) +
              ' a year in tuition for Florida residents, before housing and books. Bright Futures can cover most or all of that tuition line.';
    const admitParagraph = (c) => {
        if (c.openAdmission) {
            return 'Open admission: anyone with a high school diploma or GED can enroll. Some programs, like nursing, have their own application.';
        }
        const base = admitLine(c) + '. Nothing here is a cutoff — every campus admits students who are outside its averages';
        return isPrivate(c)
            ? base + ', and private universities weigh essays, interviews and recommendations more heavily than the state schools do.'
            : base + ', and a Florida College System transfer is a guaranteed second door into any state university.';
    };

    function costLine(d) {
        const yrs = yearsNum(d);
        const cols = collegesOf(d);
        const pub = cols.filter((c) => !isPrivate(c)).map((c) => c.tuition).filter(known);
        const priv = cols.filter((c) => isPrivate(c)).map((c) => c.tuition).filter(known);
        const range = (arr) => {
            const lo = Math.min(...arr);
            const hi = Math.max(...arr);
            return lo === hi ? usd(lo) : usd(lo) + '–' + usd(hi);
        };
        const parts = [];
        if (pub.length) {
            const avg = pub.reduce((a, b) => a + b, 0) / pub.length;
            const money = (n) => usd(Math.round((avg * n) / 100) * 100);
            if (yrs === null) {
                parts.push('At the public campuses, in-state tuition runs ' + range(pub) + ' a year.');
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
        if (!parts.length) parts.push('We couldn’t find tuition figures for the schools that offer it.');
        return (d.years ? d.years + ' full-time. ' : 'Length unknown. ') + parts.join(' ');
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
        careerPay, hasPay, usPay, hasFloridaPay, payWhere, hourly, payLow, payHigh, payLine, jobTitles,
        admitLine, testLine, tuitionLine, tuitionLabel, costParagraph, admitParagraph, costLine, related,
        home, milesFromHome, driveLine,
        isSavedCollege, isSavedDegree, planDegree,
        toggleSaveCollege, toggleSaveDegree, togglePlan,
    };
}
