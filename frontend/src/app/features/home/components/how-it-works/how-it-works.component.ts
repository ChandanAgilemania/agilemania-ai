import { Component } from '@angular/core';

@Component({
  selector: 'app-how-it-works',
  standalone: true,
  templateUrl: './how-it-works.component.html',
  styleUrl: './how-it-works.component.scss'
})
export class HowItWorksComponent {
  steps = [
    {
      number: '01',
      title: 'Share Your Profile',
      description: 'Upload your CV, connect LinkedIn, or build your resume from scratch'
    },
    {
      number: '02',
      title: 'Get AI Analysis',
      description: 'Our AI analyzes your skills, experience, and career gaps'
    },
    {
      number: '03',
      title: 'Receive Insights',
      description: 'Get personalized recommendations and a clear action plan'
    }
  ];
}
