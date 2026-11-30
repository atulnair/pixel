<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { login, register } from '@/routes';
</script>

<template>
    <Head title="Pixel">
        <link rel="preconnect" href="https://fonts.googleapis.com" />
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin="anonymous" />
        <link
            href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,700&family=Sora:wght@400;500;600&display=swap"
            rel="stylesheet"
        />
    </Head>

    <div class="pixel-landing relative min-h-screen overflow-hidden text-[#e8eef5]">
        <div class="pixel-landing__bg absolute inset-0" aria-hidden="true" />
        <div class="pixel-landing__grain absolute inset-0" aria-hidden="true" />

        <header class="relative z-10 flex items-center justify-between px-6 py-5 md:px-10">
            <p class="pixel-landing__brand font-[Fraunces] text-2xl font-semibold tracking-tight md:text-3xl">
                Pixel
            </p>
            <nav class="flex items-center gap-3 text-sm">
                <Link
                    v-if="$page.props.auth.user"
                    href="/generations/create"
                    class="rounded-md bg-[#7ec8c8] px-4 py-2 font-medium text-[#0b1520] transition hover:bg-[#9ad6d6]"
                >
                    Generate
                </Link>
                <template v-else>
                    <Link
                        :href="login()"
                        class="px-3 py-2 text-[#b7c4d4] transition hover:text-white"
                    >
                        Log in
                    </Link>
                    <Link
                        :href="register()"
                        class="rounded-md bg-[#7ec8c8] px-4 py-2 font-medium text-[#0b1520] transition hover:bg-[#9ad6d6]"
                    >
                        Get started
                    </Link>
                </template>
            </nav>
        </header>

        <main
            class="relative z-10 mx-auto flex min-h-[calc(100vh-5rem)] max-w-5xl flex-col justify-end px-6 pb-16 pt-24 md:justify-center md:px-10 md:pb-24"
        >
            <div class="max-w-xl">
                <h1
                    class="pixel-landing__headline font-[Fraunces] text-4xl leading-[1.08] font-medium tracking-tight text-white sm:text-5xl md:text-6xl"
                >
                    Images you can price before you generate.
                </h1>
                <p class="pixel-landing__sub mt-5 max-w-md font-[Sora] text-base leading-relaxed text-[#a8b8cb] md:text-lg">
                    Pixel runs on Pixelforge. See a clear estimate up front, pay provider cost plus 25%, and never get charged when a generation fails.
                </p>
                <div class="pixel-landing__cta mt-8 flex flex-wrap gap-3">
                    <Link
                        v-if="$page.props.auth.user"
                        href="/generations/create"
                        class="rounded-md bg-[#7ec8c8] px-5 py-2.5 font-[Sora] text-sm font-semibold text-[#0b1520] transition hover:bg-[#9ad6d6]"
                    >
                        Open studio
                    </Link>
                    <template v-else>
                        <Link
                            :href="register()"
                            class="rounded-md bg-[#7ec8c8] px-5 py-2.5 font-[Sora] text-sm font-semibold text-[#0b1520] transition hover:bg-[#9ad6d6]"
                        >
                            Create an account
                        </Link>
                        <Link
                            :href="login()"
                            class="rounded-md border border-white/20 px-5 py-2.5 font-[Sora] text-sm font-medium text-white transition hover:border-white/40 hover:bg-white/5"
                        >
                            Log in
                        </Link>
                    </template>
                </div>
            </div>
        </main>
    </div>
</template>

<style scoped>
.pixel-landing {
    font-family: Sora, ui-sans-serif, system-ui, sans-serif;
    background: #071018;
}

.pixel-landing__bg {
    background:
        radial-gradient(ellipse 80% 60% at 70% 20%, rgba(126, 200, 200, 0.22), transparent 55%),
        radial-gradient(ellipse 50% 40% at 15% 80%, rgba(62, 110, 160, 0.35), transparent 50%),
        linear-gradient(160deg, #071018 0%, #0d1b2a 45%, #132536 100%);
    animation: pixel-bg-drift 18s ease-in-out infinite alternate;
}

.pixel-landing__grain {
    opacity: 0.18;
    background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='0.55'/%3E%3C/svg%3E");
    background-size: 180px 180px;
    mix-blend-mode: soft-light;
    pointer-events: none;
}

.pixel-landing__brand {
    animation: pixel-rise 700ms ease-out both;
}

.pixel-landing__headline {
    animation: pixel-rise 900ms 80ms ease-out both;
}

.pixel-landing__sub {
    animation: pixel-rise 900ms 160ms ease-out both;
}

.pixel-landing__cta {
    animation: pixel-rise 900ms 240ms ease-out both;
}

@keyframes pixel-rise {
    from {
        opacity: 0;
        transform: translateY(14px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes pixel-bg-drift {
    from {
        transform: scale(1) translate(0, 0);
    }
    to {
        transform: scale(1.04) translate(-1.5%, 1%);
    }
}
</style>
