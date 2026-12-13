@extends('frontend.layout')

@section('meta_title', 'About Us')
@section('meta_description',
    'Learn about Degchi Dine — our heritage, story, authentic Dum-style cooking and the passion
    behind every clay-pot meal.')

    @push('front_css')
        <style>
            /* ─── Our Sister Concerns (sister brand cards) ─── */
            /* Same section background as the other sections (values strip / reels) */
            .sister-concerns-section {
                position: relative;
                overflow: hidden;
                background: linear-gradient(160deg, #0e4450 0%, #1a5c6a 50%, #0e4450 100%);
            }

            .sc-section {
                max-width: 760px;
                margin: 0 auto;
                text-align: center;
            }

            .sc-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
                gap: 24px;
            }

            .sc-section a.sc-card {
                display: flex;
                flex-direction: column;
                align-items: center;
                gap: 6px;
                padding: 28px 20px 24px;
                background: #fff;
                color: var(--text-main);
                text-decoration: none;
                border: 1px solid var(--border-color);
                border-bottom: 5px solid var(--brand);
                border-radius: 16px;
                box-shadow: var(--shadow-sm);
                transition: transform .3s ease, box-shadow .3s ease;
            }

            .sc-section a.sc-card:hover,
            .sc-section a.sc-card:focus-visible {
                transform: translateY(-6px);
                box-shadow: var(--shadow-lg);
            }

            .sc-section a.sc-card:focus-visible {
                outline: 3px solid var(--brand);
                outline-offset: 3px;
            }

            .sc-logo {
                display: flex;
                align-items: center;
                justify-content: center;
                height: 190px;
                width: 100%;
                overflow: hidden;
                border-radius: 10px;
                background: #fff;
            }

            .sc-section .sc-logo img {
                max-width: 100%;
                max-height: 100%;
                width: auto;
                height: auto;
                object-fit: contain;
            }

            .sc-name {
                margin-top: 12px;
                font-size: 1.15rem;
                font-weight: 700;
                color: var(--text-main);
            }

            .sc-link {
                font-size: .92rem;
                font-weight: 600;
                color: var(--brand);
                text-decoration: underline;
            }

            .sc-section a.sc-card:hover .sc-link {
                color: var(--brand-secondary);
            }

            @media (max-width: 575.98px) {
                .sc-logo {
                    height: 150px;
                }
            }

            @media (prefers-reduced-motion: reduce) {
                .sc-section a.sc-card {
                    transition: none;
                }
            }
        </style>
    @endpush

@section('frontend_content')

    <x-frontend.page-header title="About Degchi Dine" eyebrow=""
        subtitle="A love for authentic flavours, traditional cooking and unforgettable moments." />

    {{-- ─── About Content Section (shared partial) ─── --}}
    @include('frontend.partials.home.about_partials', ['ctaText' => 'Contact Us', 'aboutPage' => true])



    {{-- ─── Our Sister Concerns  ─── --}}
    <section class="section-block py-5 sister-concerns-section" id="sister-concerns">
        <div class="container px-4 px-lg-5">
            <div class="sc-section">
                <x-frontend.section-heading title="Our Sister Concerns" subtitle="Meet the other food brands in our family."
                    icon="fa-solid fa-people-roof" />

                <div class="sc-grid">
                    <a class="sc-card reveal reveal-delay-1" href="https://www.facebook.com/Degchibarictg/" target="_blank"
                        rel="noopener noreferrer">
                        <span class="sc-logo">
                            <img src="{{ asset('assets/frontend/images/sister/degchi-bari.webp') }}" alt="Degchi Bari"
                                loading="lazy" />
                        </span>
                        <span class="sc-name">Degchi Bari</span>
                        <span class="sc-link"><i class="fa-brands fa-facebook-f me-1"></i>Visit on Facebook</span>
                    </a>

                    <a class="sc-card reveal reveal-delay-2" href="https://www.facebook.com/Kitchenasiactg/" target="_blank"
                        rel="noopener noreferrer">
                        <span class="sc-logo">
                            <img src="{{ asset('assets/frontend/images/sister/kitchen-asia.webp') }}" alt="Kitchen Asia"
                                loading="lazy" />
                        </span>
                        <span class="sc-name">Kitchen Asia</span>
                        <span class="sc-link"><i class="fa-brands fa-facebook-f me-1"></i>Visit on Facebook</span>
                    </a>
                </div>
            </div>
        </div>
    </section>
    {{-- ─── Video Showcase Section (Reels) ─── --}}
    @if ($facebookReels->isNotEmpty())
        @include('frontend.partials.home.reels')
    @endif
    {{-- ─── Values / Mission Strip ─── --}}
    <section class="about-values-section section-block py-5">
        <div class="container px-4 px-lg-5">
            <div class="row g-4 text-center">
                <div class="col-12 col-md-4 reveal">
                    <div class="dark-glass-card">
                        <div class="dark-glass-card-icon"><i class="bi bi-award-fill"></i></div>
                        <h5 class="dark-glass-card-title">Traditional Flavours</h5>
                        <p class="dark-glass-card-text">Every dish is made with traditional cooking methods and a touch of
                            home-style recipes, for a truly authentic taste.</p>
                    </div>
                </div>
                <div class="col-12 col-md-4 reveal">
                    <div class="dark-glass-card">
                        <div class="dark-glass-card-icon"><i class="bi bi-people-fill"></i></div>
                        <h5 class="dark-glass-card-title">Warm Hospitality</h5>
                        <p class="dark-glass-card-text">We offer more than just food — for every guest, we create a warm,
                            heartfelt atmosphere that feels like family.</p>
                    </div>
                </div>
                <div class="col-12 col-md-4 reveal">
                    <div class="dark-glass-card">
                        <div class="dark-glass-card-icon"><i class="bi bi-stars"></i></div>
                        <h5 class="dark-glass-card-title">Guaranteed Quality</h5>
                        <p class="dark-glass-card-text">With carefully selected ingredients, fresh produce and quality
                            spices in every dish, we ensure great taste and consistent quality.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>



@endsection
