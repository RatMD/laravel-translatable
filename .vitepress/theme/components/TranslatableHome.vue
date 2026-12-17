<template>
    <div class="translatable-home">
        <Section variant="ink" class="hero">
            <div class="intro">
                <div>
                    <Eyebrow>Laravel Translatable · v{{ theme.rat.version }} Beta</Eyebrow>
                    <h1>
                        One model.<br />
                        <span class="laravel">Many locales</span><b>.</b>
                    </h1>
                    <p class="lead">Translate Eloquent attributes, read them in the current locale and sort results by their translated values.</p>
                    <div class="actions">
                        <Button :href="withBase('/guide/start.html')">Get started <IconArrowRight :size="19" /></Button>
                        <Button variant="outline" :href="withBase('/reference/overview.html')">API reference</Button>
                    </div>
                    <div class="install-command">
                        <button class="install" type="button" @click="copy" aria-label="Copy Composer install command">
                            <span aria-hidden="true">$</span><code>{{ command }}</code>
                            <IconCheck v-if="copied" :size="18" /><IconCopy v-else :size="18" />
                        </button>
                        <span role="status">
                            <Transition name="copy-tip">
                                <span v-if="status" class="copy-tooltip">{{ status }}</span>
                            </Transition>
                        </span>
                    </div>
                </div>

                <div class="demo">
                    <svg viewBox="0 0 510 385" class="globe" aria-hidden="true">
                        <defs>
                            <pattern id="dots" width="18" height="18" patternUnits="userSpaceOnUse">
                                <circle cx="2" cy="2" r="1.2" fill="#627071" />
                            </pattern>
                        </defs>
                        <rect width="510" height="385" fill="url(#dots)" opacity=".55" />
                        <g transform="translate(255 191) rotate(-17)">
                            <circle r="144" cy="9" fill="#101416" />
                            <g fill="none" stroke="#f74b31" stroke-width="2.5">
                                <circle r="144" fill="#242a2d" />
                                <ellipse rx="101" ry="144" />
                                <ellipse rx="42" ry="144" />
                                <path d="M-144 0H144 M-129 -64Q0 -32 129 -64 M-94 -109Q0 -74 94 -109 M-129 64Q0 32 129 64 M-94 109Q0 74 94 109"/>
                            </g>
                            <path d="M-145 -43C-311 17 -111 57 42 46S308 -6 146 -43"
                                fill="none" stroke="#f9e520" stroke-width="2.5" stroke-dasharray="7 7" />
                            <circle cx="-106" cy="35" r="6" fill="#f9e520" />
                        </g>
                        <g v-for="bubble in bubbles" :key="bubble.word" :transform="bubble.position">
                            <path :d="bubblePath" transform="translate(5 7)" fill="#101416" />
                            <path :d="bubblePath" :fill="bubble.color" stroke="#131719" stroke-width="3" stroke-linejoin="round" />
                            <text x="89" y="52" text-anchor="middle" fill="#181c1e" font-size="35" font-weight="850" letter-spacing="-1.5">{{ bubble.word }}</text>
                        </g>
                        <path d="M54 270h22m-11 -11v22m330 36h22m-11 -11v22m-85 -286h16m-8 -8v16" stroke="#f74b31" stroke-width="3"/>
                    </svg>
                    <a class="mongo" :href="withBase('/guide/configuration.html#mongodb')"
                        aria-label="MongoDB support (experimental) — view setup">
                        <IconBrandMongodb :size="21" aria-hidden="true" />
                        MongoDB support
                        <IconArrowUpRight :size="16" aria-hidden="true" />
                    </a>
                </div>
            </div>
        </Section>

        <Section edge-top class="guides">
            <Eyebrow>Developer guides</Eyebrow>
            <h2>Working with translations<span>.</span></h2>
            <div class="topics">
                <Card v-for="item in guides" :key="item.href" shadow="hover">
                    <CardIcon><component :is="item.icon" :size="32" :stroke-width="1.6" /></CardIcon>
                    <CardHeader>
                        <CardTitle as="h3">{{ item.title }}</CardTitle>
                        <CardDescription>{{ item.text }}</CardDescription>
                    </CardHeader>
                    <CardFooter>
                        <Button :href="withBase(item.href)" size="sm" colour="var(--accent-readable)" soft>
                            {{ item.action }}
                        </Button>
                    </CardFooter>
                </Card>
            </div>
            <div class="updates">
                <strong>Moving to v{{ theme.rat.version }}?</strong>
                <TextLink :href="withBase('/guide/upgrade.html')">Upgrade guide</TextLink>
                <TextLink :href="withBase('/changelog/overview.html')">Package changes</TextLink>
            </div>
        </Section>

        <CallToAction>
            <CallToActionContent class="invitation">
                <CallToActionTitle>You have a curious snout?<br />Then run with the rats.</CallToActionTitle>
                <CallToActionDescription>Found a translation issue? Share a model and a query that reproduce it.</CallToActionDescription>
            </CallToActionContent>
            <div class="actions">
                <Button href="https://github.com/RatMD/laravel-translatable" variant="dark">
                    <IconBrandGithub :size="21" /> View on GitHub
                </Button>
                <Button href="https://rat.md/join-the-rats" variant="light-outline" class="join">Join the rats</Button>
            </div>
        </CallToAction>
    </div>
</template>

<script setup lang="ts">
import { onUnmounted, ref } from 'vue';
import { useData, withBase } from 'vitepress';
import type { RatThemeConfig } from '@rat.md/vitepress-theme/config';
import { Button, Eyebrow, Section } from '@rat.md/fur';
import { Card, CardDescription, CardFooter, CardHeader, CardIcon, CardTitle } from '@rat.md/fur/card';
import { TextLink } from '@rat.md/fur/text-link';
import { CallToAction, CallToActionContent, CallToActionDescription, CallToActionTitle } from '@rat.md/fur/call-to-action';
import { IconArrowRight, IconArrowUpRight, IconBrandMongodb, IconLanguage, IconDatabase, IconSortAscendingLetters, IconBrandGithub, IconCheck, IconCopy } from '@tabler/icons-vue';

const { theme } = useData<RatThemeConfig>();
const command = 'composer require ' + theme.value.rat.packageName;
const copied = ref(false);
const status = ref('');
let timer: ReturnType<typeof setTimeout>;

async function copy() {
    try {
        await navigator.clipboard.writeText(command);
        copied.value = true;
        status.value = 'Command copied';
    } catch {
        copied.value = false;
        status.value = 'Select the command to copy it manually.';
    }

    clearTimeout(timer);
    timer = setTimeout(() => {
        copied.value = false;
        status.value = '';
    }, copied.value ? 2000 : 4000);
}

onUnmounted(() => clearTimeout(timer));

const bubblePath = 'M18 0H160Q178 0 178 18V59Q178 77 160 77H67L38 99L42 77H18Q0 77 0 59V18Q0 0 18 0Z';
const bubbles = [
    { word: 'Hello!', color: '#f9e520', position: 'translate(33 70) rotate(-8)' },
    { word: 'Hallo!', color: '#ff654a', position: 'translate(302 104) rotate(7)' },
    { word: 'Bonjour!', color: '#f5f7f5', position: 'translate(156 262) rotate(-4)' },
];

const guides = [
    { icon: IconLanguage, action: 'Set up a model', title: 'Translate a post', href: '/guide/usage.html',
      text: 'Write a title in two languages and read it with a fallback.' },
    { icon: IconSortAscendingLetters, action: 'Explore query scopes', title: 'Filter and sort', href: '/reference/queries.html',
      text: 'Find a title across locales and sort a list by its translated values.' },
    { icon: IconDatabase, action: 'See eager loading', title: 'Load a collection', href: '/reference/loading.html',
      text: 'Fetch translations for every model in a single extra query.' },
];
</script>

<style scoped>
.hero { background: var(--rat-ink); color: #f5f7f5; }
.intro {
    display: grid;
    grid-template-columns: 1.15fr 1fr;
    align-items: center;
    gap: 6%;
    padding: 70px 0 144px;
}
.mongo {
    position: absolute;
    bottom: -24px;
    right: 3%;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 10px 5px 7px;
    color: #062b20;
    background: #64edaa;
    border-radius: 5px;
    box-shadow: 3px 4px 0 #0c1112;
    font-size: 14px;
    line-height: 1.4;
    font-weight: 800;
    transform: rotate(-3deg);
}
.mongo:hover, .mongo:focus-visible { background: #94ffcb; transform: rotate(0deg); }
.mongo:focus-visible { outline: 2px solid white; outline-offset: 4px; }
@media (prefers-reduced-motion: no-preference) {
    .mongo { transition: transform .18s ease, background .18s ease; }
}
.hero .eyebrow { color: #ccd5d2; }
h1, .guides h2 { font-weight: 850; letter-spacing: -.055em; line-height: 1.04; }
h1 {
    font-size: clamp(46px, 5.1vw, 76px);
    line-height: 1.07;
    letter-spacing: -.065em;
    margin: 24px 0 25px;
}
.laravel, h2 span { color: var(--color-primary); }
h1 b, .install span { color: var(--color-secondary); }
.lead { font-size: 18px; line-height: 1.65; color: #c6d0cc; max-width: 485px; margin: 24px 0 30px; }
.actions, .install, .updates { display: flex; align-items: center; gap: 12px; }
.actions { flex-wrap: wrap; flex-shrink: 0; }
.install-command { position: relative; width: fit-content; max-width: 100%; margin-top: 24px; }
.install {
    color: #e6ece9;
    font: 14px var(--vp-font-family-mono);
    cursor: pointer;
    text-align: left;
    max-width: 100%;
}
.install code { user-select: all; overflow-wrap: anywhere; }
.install svg { flex-shrink: 0; color: #b7c4c0; }
.install:hover svg { color: var(--color-secondary); }
.copy-tooltip {
    position: absolute;
    bottom: calc(100% + 9px);
    right: -4px;
    z-index: 1;
    width: max-content;
    max-width: 100%;
    padding: 6px 10px;
    background: #101214;
    color: white;
    box-shadow: 0 2px 8px #0003;
    font-size: 13px;
    line-height: 1.4;
    pointer-events: none;
}
@media (prefers-reduced-motion: no-preference) {
    .copy-tip-enter-active { transition: opacity 160ms ease-out, translate 160ms ease-out; }
    .copy-tip-leave-active { transition: opacity 120ms ease-in, translate 120ms ease-in; }
    .copy-tip-enter-from, .copy-tip-leave-to { opacity: 0; translate: 0 5px; }
}
.copy-tooltip::after {
    content: '';
    position: absolute;
    top: 100%;
    right: 8px;
    border: 5px solid transparent;
    border-top-color: #101214;
}
.demo { position: relative; min-width: 0; max-width: 550px; }
.globe { display: block; width: 100%; }
.guides { padding: 48px 0 36px; }
.guides h2 { font-size: clamp(36px, 4vw, 62px); }
.topics { display: grid; grid-template-columns: repeat(3, 1fr); margin: 48px 0 36px; gap: 36px; }
.updates { border-top: 1px solid var(--vp-c-divider); padding: 24px 0; flex-wrap: wrap; gap: 12px 26px; font-size: 15px; }
.invitation, .translatable-home .join {
    color: white;
    text-shadow: 0 1px 3px #751c10a6;
}
.translatable-home .join { border-color: white; }
.translatable-home .join:hover, .translatable-home .join:focus-visible { background: #972e1e; }

/* Let the footer edge overlap the invitation on this page only. */
:global(.Layout:has(.translatable-home) > .VPFooter) { margin-top: 0; }

@media (min-width: 1600px) {
    .intro { padding-top: 100px; }
}
@media (max-width: 1100px) {
    h1 { font-size: 58px; }
}
@media (max-width: 920px) {
    .intro, .topics { grid-template-columns: 1fr; gap: 20px; }
    .intro { padding: 62px 0 110px; }
    .demo { width: 100%; margin-inline: auto; }
    .topics { margin: 28px 0; }
}
@media (max-width: 600px) {
    h1 { font-size: clamp(36px, 10.5vw, 48px); }
}
@media (max-width: 540px) {
    .install { font-size: 12px; gap: 8px; }
    .lead { font-size: 16px; }
    .mongo { right: 2%; bottom: -42px; }
    .updates { flex-direction: column; align-items: start; }
}
</style>
