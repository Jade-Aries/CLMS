<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Download, X } from 'lucide-vue-next';

interface Course {
    id: number;
    title: string;
}

interface Teacher {
    id: number;
    name: string;
}

interface Student {
    id: number;
    name: string;
}

interface Props {
    student: Student;
    course: Course;
    teacher: Teacher | null;
    average: number;
    completionDate: string;
    appName: string;
}

const props = defineProps<Props>();
const isGenerating = ref(false);

const formattedDate = computed(() => {
    const date = new Date(props.completionDate);
    return date.toLocaleDateString('en-US', {
        weekday: 'long',
        year: 'numeric',
        month: 'long',
        day: 'numeric',
    });
});

function generatePdf(): void {
    if (isGenerating.value) {
        return;
    }

    isGenerating.value = true;

    // Navigate to the PDF download endpoint
    window.location.href = `/student/courses/${props.course.id}/certificate/download`;

    // Reset loading state after a short delay
    setTimeout(() => {
        isGenerating.value = false;
    }, 1000);
}

function closeCertificate(): void {
    router.visit(`/student/courses/${props.course.id}`);
}
</script>

<template>
    <AppLayout>
        <Head :title="`Certificate - ${course.title}`" />

        <div class="certificate-wrapper" style="min-height: 100vh; background: white; padding: 2rem 1rem;">
            <div class="max-w-7xl mx-auto">
                <!-- Button Container -->
                <div class="flex justify-center gap-4 mb-8">
                    <Button
                        class="bg-green-700 text-white hover:bg-green-800"
                        @click="generatePdf"
                        :disabled="isGenerating"
                    >
                        <Download class="h-4 w-4 mr-2" />
                        {{ isGenerating ? 'Generating PDF...' : 'Download PDF' }}
                    </Button>
                    <Button
                        variant="outline"
                        class="bg-gray-600 text-white hover:bg-gray-700 border-gray-600"
                        @click="closeCertificate"
                    >
                        <X class="h-4 w-4 mr-2" />
                        Done
                    </Button>
                </div>

                <!-- Certificate -->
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

                        <div class="student-name">{{ student.name }}</div>

                        <p class="recognition-text">
                            Has successfully completed the
                        </p>

                        <div class="course-name">{{ course.title.toUpperCase() }}</div>

                        <p class="recognition-text">
                            With an average score of <strong>{{ average }}%</strong>
                        </p>

                        <p class="completion-date">{{ formattedDate }}</p>
                    </div>

                    <!-- Bottom section with signatures -->
                    <div class="bottom-section">
                        <div class="signatures-container">
                            <div class="signature">
                                <div class="signature-line"></div>
                                <div class="signature-label">{{ teacher?.name || 'Teacher' }}</div>
                            </div>

                            <div class="signature">
                                <div class="signature-line"></div>
                                <div class="signature-label">{{ student.name }}</div>
                            </div>
                        </div>
                    </div>

                    <!-- Bottom bands -->
                    <div class="bottom-bands">
                        <div class="bottom-band-light"></div>
                        <div class="bottom-band-dark"></div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
.certificate-wrapper {
    min-height: 100vh;
    background: white;
    padding: 2rem 1rem;
}

.certificate {
    width: 100%;
    max-width: 1200px;
    margin: 0 auto;
    background: #ffffff;
    position: relative;
    padding: 0;
    box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    min-height: 80vh;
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
    display: flex;
    justify-content: center;
}

.signatures-container {
    display: table;
    width: 100%;
    margin-bottom: 20px;
    padding: 0;
    table-layout: fixed;
}

.signature {
    display: table-cell;
    text-align: center;
    width: 50%;
    vertical-align: bottom;
    padding: 0 80px;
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
