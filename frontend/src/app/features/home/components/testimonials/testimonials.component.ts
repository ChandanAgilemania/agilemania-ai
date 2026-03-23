import { Component } from '@angular/core';

interface Testimonial {
  quote: string;
  name: string;
  role: string;
  initials: string;
  avatarColor: string;
}

@Component({
  selector: 'app-testimonials',
  standalone: true,
  templateUrl: './testimonials.component.html',
  styleUrl: './testimonials.component.scss'
})
export class TestimonialsComponent {
  testimonials: Testimonial[] = [
    {
      quote: 'Agilemania AI helped me identify the exact skill gaps that were holding me back. Within 3 months, I landed my dream role!',
      name: 'Priya Sharma',
      role: 'Senior Product Manager at Google',
      initials: 'PS',
      avatarColor: '#667eea'
    },
    {
      quote: 'The ATS analysis was eye-opening. I had no idea my resume was missing so many critical keywords.',
      name: 'Rahul Verma',
      role: 'Scrum Master at Microsoft',
      initials: 'RV',
      avatarColor: '#f6ad55'
    },
    {
      quote: 'The AI-driven skill assessment really pushed me to think deeper about my expertise. Highly recommended!',
      name: 'Anjali Patel',
      role: 'Agile Coach at Infosys',
      initials: 'AP',
      avatarColor: '#667eea'
    }
  ];
}
