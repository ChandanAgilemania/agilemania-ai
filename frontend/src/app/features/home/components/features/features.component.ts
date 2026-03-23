import { Component } from '@angular/core';

interface Feature {
  icon: string;
  title: string;
  description: string;
}

@Component({
  selector: 'app-features',
  standalone: true,
  templateUrl: './features.component.html',
  styleUrl: './features.component.scss'
})
export class FeaturesComponent {
  features: Feature[] = [
    {
      icon: 'document',
      title: 'ATS-Optimized Resume',
      description: 'Get your CV scored and optimized for Applicant Tracking Systems used by 90% of companies'
    },
    {
      icon: 'brain',
      title: 'AI Skill Assessment',
      description: 'Conversational AI evaluates your depth of knowledge with scenario-based questions'
    },
    {
      icon: 'target',
      title: 'Skill Gap Analysis',
      description: 'Compare your profile against market demands from real job postings'
    },
    {
      icon: 'roadmap',
      title: 'Career Roadmap',
      description: 'Get personalized learning paths aligned with your career goals'
    }
  ];
}
