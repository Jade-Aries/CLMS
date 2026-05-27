<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate of Completion - {{ $course->title }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 0;
        }
        
        html, body {
            height: 100%;
            width: 100%;
            overflow: hidden;
            margin: 0;
            padding: 0;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Arial', sans-serif;
            background: white;
            padding: 0;
            margin: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            position: relative;
        }
        
        /* Background pattern */
        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image: 
                repeating-linear-gradient(45deg, transparent, transparent 35px, rgba(22, 163, 74, 0.03) 35px, rgba(22, 163, 74, 0.03) 70px),
                repeating-linear-gradient(-45deg, transparent, transparent 35px, rgba(22, 163, 74, 0.03) 35px, rgba(22, 163, 74, 0.03) 70px);
            z-index: 0;
        }
        
        .certificate {
            width: 100%;
            height: 100%;
            min-height: 100%;
            max-height: 100%;
            margin: 0;
            background: white;
            position: relative;
            padding: 0;
            box-sizing: border-box;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
            page-break-inside: avoid;
            page-break-after: avoid;
            page-break-before: avoid;
            z-index: 1;
        }
        
        /* Top bands */
        .top-bands {
            position: relative;
            width: 100%;
            z-index: 2;
        }
        
        .top-band-dark {
            height: 25px;
            background: #1a5f3f;
            width: 100%;
        }
        
        .top-band-light {
            height: 15px;
            background: #16a34a;
            width: 100%;
        }
        
        /* Corner decorations */
        .corner-decoration {
            position: absolute;
            width: 80px;
            height: 80px;
            border: 3px solid #1a5f3f;
            z-index: 3;
        }
        
        .corner-top-left {
            top: 25px;
            left: 0;
            border-right: none;
            border-bottom: none;
            clip-path: polygon(0 0, 100% 0, 100% 100%);
        }
        
        .corner-top-right {
            top: 25px;
            right: 0;
            border-left: none;
            border-bottom: none;
            clip-path: polygon(0 0, 100% 0, 0 100%);
        }
        
        /* Company header - centered */
        .company-header {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            position: relative;
            z-index: 2;
            padding: 0 0 15px 0;
            margin-bottom: 10px;
        }
        
        .company-name {
            font-size: 22px;
            font-weight: bold;
            color: #1a5f3f;
            font-family: 'Arial', sans-serif;
            text-align: center;
        }
        
        /* Main content */
        .certificate-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 30px 60px;
            position: relative;
            z-index: 2;
        }
        
        .certificate-title {
            font-size: 38px;
            font-weight: bold;
            color: #1a5f3f;
            margin-top: 0;
            margin-bottom: 25px;
            font-family: 'Arial', sans-serif;
            text-align: center;
            letter-spacing: 2px;
        }
        
        .presentation-text {
            font-size: 15px;
            color: #333;
            margin-bottom: 20px;
            text-align: center;
            font-family: 'Arial', sans-serif;
        }
        
        .student-name {
            font-size: 44px;
            font-weight: bold;
            color: #1a5f3f;
            font-style: italic;
            margin: 25px 0;
            font-family: 'Georgia', serif;
            text-align: center;
        }
        
        .recognition-text {
            font-size: 15px;
            color: #333;
            margin: 15px 0;
            text-align: center;
            font-family: 'Arial', sans-serif;
        }
        
        .course-name {
            font-size: 24px;
            font-weight: bold;
            color: #000;
            margin: 15px 0;
            text-align: center;
            font-family: 'Arial', sans-serif;
        }
        
        .completion-date {
            font-size: 15px;
            color: #333;
            margin-top: 15px;
            text-align: center;
            font-family: 'Arial', sans-serif;
        }
        
        /* Bottom section with signatures */
        .bottom-section {
            position: relative;
            width: 100%;
            padding: 30px 60px 20px;
            z-index: 2;
        }
        
        .signatures-container {
            display: table;
            width: 100%;
            margin-bottom: 20px;
            padding: 0 60px;
        }
        
        .signature {
            display: table-cell;
            text-align: center;
            width: 50%;
            vertical-align: bottom;
            padding: 0 50px;
        }
        
        .signature-line {
            width: 100%;
            max-width: 250px;
            height: 2px;
            background: #1a5f3f;
            margin: 0 auto 8px;
        }
        
        .signature-label {
            font-size: 14px;
            color: #333;
            font-weight: 500;
            font-family: 'Arial', sans-serif;
            text-align: center;
        }
        
        /* Bottom bands */
        .bottom-bands {
            position: relative;
            width: 100%;
            z-index: 2;
        }
        
        .bottom-band-light {
            height: 15px;
            background: #16a34a;
            width: 100%;
        }
        
        .bottom-band-dark {
            height: 25px;
            background: #1a5f3f;
            width: 100%;
        }
    </style>
</head>
<body>
    <div class="certificate">
        <!-- Top bands -->
        <div class="top-bands">
            <div class="top-band-dark"></div>
            <div class="top-band-light"></div>
        </div>
        
        <!-- Corner decorations -->
        <div class="corner-decoration corner-top-left"></div>
        <div class="corner-decoration corner-top-right"></div>
        
        <!-- Main content -->
        <div class="certificate-content">
            <!-- Company header - centered -->
            <div class="company-header">
                <div class="company-name">ECOLEARN</div>
            </div>
            
            <div class="certificate-title">Certificate of Completion</div>
            
            <p class="presentation-text">This Certificate is proudly presented to</p>
            
            <div class="student-name">{{ $student->name }}</div>
            
            <p class="recognition-text">
                Has successfully completed the
            </p>
            
            <div class="course-name">{{ strtoupper($course->title) }}</div>
            
            <p class="recognition-text">
                With an average score of <strong>{{ $average }}%</strong>
            </p>
            
            <p class="completion-date">{{ $completionDate->format('l, F j, Y') }}</p>
        </div>
        
        <!-- Bottom section with signatures -->
        <div class="bottom-section">
            <div class="signatures-container">
                <div class="signature">
                    <div class="signature-line"></div>
                    <div class="signature-label">{{ $teacher->name ?? 'Teacher' }}</div>
                </div>
                
                <div class="signature">
                    <div class="signature-line"></div>
                    <div class="signature-label">{{ $student->name }}</div>
                </div>
            </div>
        </div>
        
        <!-- Bottom bands -->
        <div class="bottom-bands">
            <div class="bottom-band-light"></div>
            <div class="bottom-band-dark"></div>
        </div>
    </div>
</body>
</html>
