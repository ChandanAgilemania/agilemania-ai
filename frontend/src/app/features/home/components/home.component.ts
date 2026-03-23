import { Component } from '@angular/core';
import { HeroComponent } from './hero/hero.component';
import { StatsComponent } from './stats/stats.component';
import { FeaturesComponent } from './features/features.component';
import { HowItWorksComponent } from './how-it-works/how-it-works.component';
import { TestimonialsComponent } from './testimonials/testimonials.component';
import { CtaComponent } from './cta/cta.component';

@Component({
  selector: 'app-home',
  standalone: true,
  imports: [
    HeroComponent,
    StatsComponent,
    FeaturesComponent,
    HowItWorksComponent,
    TestimonialsComponent,
    CtaComponent
  ],
  template: `
    <app-hero />
    <app-stats />
    <app-features />
    <app-how-it-works />
    <app-testimonials />
    <app-cta />
  `
})
export class HomeComponent {}
