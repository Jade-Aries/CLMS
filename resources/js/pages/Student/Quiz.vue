<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import {
    ClipboardList,
    Clock,
    CheckCircle,
    XCircle,
    ArrowLeft,
} from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

interface QuestionOption {
    id: number;
    text: string;
    is_correct: boolean;
}

interface Question {
    id: number;
    text: string;
    type: string;
    required: boolean;
    options: QuestionOption[];
}

interface QuizData {
    id: number;
    title: string;
    description?: string | null;
    questions: Question[];
    time_limit: number | null;
    lesson: {
        id: number;
        title: string;
    };
    course: {
        id: number;
        title: string;
    };
    created_at?: string;
}

interface Submission {
    score: number;
    total_questions: number;
    percentage: number;
    submitted_at?: string;
    answers?: Record<number, number>;
    is_finalized?: boolean;
}

interface Props {
    quiz: QuizData;
    submission?: Submission | null;
    canRetake?: boolean;
    certificateDownloaded?: boolean;
}

const props = defineProps<Props>();

// Initialize answers from submission if available, otherwise empty
const answers = ref<Record<number, number>>(props.submission?.answers || {});
const canRetake = ref(props.canRetake ?? true);
const certificateDownloaded = ref(props.certificateDownloaded ?? false);
// Show results if there's a submission or certificate is downloaded
const showResults = ref(!!props.submission || props.certificateDownloaded);
const timeRemaining = ref<number | null>(props.quiz.time_limit ? props.quiz.time_limit * 60 : null);
const timerInterval = ref<number | null>(null);
const startTime = ref<number>(Date.now());
const isSubmitting = ref(false);
const showTimeUpDialog = ref(false);

// Start timer if time limit exists
if (timeRemaining.value !== null) {
    timerInterval.value = window.setInterval(() => {
        if (timeRemaining.value !== null && timeRemaining.value > 0) {
            timeRemaining.value--;
        } else if (timeRemaining.value === 0) {
            if (timerInterval.value !== null) {
                clearInterval(timerInterval.value);
            }
            showTimeUpDialog.value = true;
        }
    }, 1000);
}

function formatTime(seconds: number): string {
    const mins = Math.floor(seconds / 60);
    const secs = seconds % 60;
    return `${mins}:${secs.toString().padStart(2, '0')}`;
}

function getAnswerForQuestion(questionId: number): number | null {
    return answers.value[questionId] ?? null;
}

function setAnswerForQuestion(questionId: number, optionIndex: number | null): void {
    if (showResults.value) {
        return;
    }
    if (optionIndex === null) {
        const newAnswers = { ...answers.value };
        delete newAnswers[questionId];
        answers.value = newAnswers;
    } else {
        answers.value = {
            ...answers.value,
            [questionId]: optionIndex,
        };
    }
}

function submitQuiz(): void {
    if (isSubmitting.value || showResults.value) {
        return;
    }

    // Check if all required questions are answered
    const requiredQuestions = props.quiz.questions?.filter(q => q.required) || [];
    const answeredQuestionIds = Object.keys(answers.value).map(id => parseInt(id));
    const unansweredRequired = requiredQuestions.filter(q => !answeredQuestionIds.includes(q.id));

    if (unansweredRequired.length > 0) {
        alert(`Please answer all required questions. You still need to answer ${unansweredRequired.length} question${unansweredRequired.length > 1 ? 's' : ''}.`);
        return;
    }

    // Check if all questions are answered (optional check)
    const allQuestions = props.quiz.questions || [];
    const unansweredQuestions = allQuestions.filter(q => !answeredQuestionIds.includes(q.id));
    
    if (unansweredQuestions.length > 0) {
        if (!confirm(`You haven't answered ${unansweredQuestions.length} question${unansweredQuestions.length > 1 ? 's' : ''}. Do you want to submit anyway?`)) {
            return;
        }
    }

    // Don't stop the timer yet - only stop it after successful submission
    const timeTaken = Math.floor((Date.now() - startTime.value) / 1000);

    isSubmitting.value = true;

    router.post(
        `/student/quizzes/${props.quiz.id}/submit`,
        {
            answers: answers.value,
            time_taken: timeTaken,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                // Stop timer only after successful submission
                if (timerInterval.value !== null) {
                    clearInterval(timerInterval.value);
                    timerInterval.value = null;
                }
                showResults.value = true;
                isSubmitting.value = false;
                // Reload to get updated submission data
                router.reload({ only: ['submission', 'canRetake'] });
            },
            onError: () => {
                isSubmitting.value = false;
                // Timer continues running if submission fails
            },
        }
    );
}

function retakeQuiz(): void {
    showResults.value = false;
    answers.value = {};
    startTime.value = Date.now();
    showTimeUpDialog.value = false;
    if (timeRemaining.value !== null && props.quiz.time_limit) {
        timeRemaining.value = props.quiz.time_limit * 60;
    }
    if (timerInterval.value !== null) {
        clearInterval(timerInterval.value);
    }
    if (timeRemaining.value !== null) {
        timerInterval.value = window.setInterval(() => {
            if (timeRemaining.value !== null && timeRemaining.value > 0) {
                timeRemaining.value--;
            } else if (timeRemaining.value === 0) {
                if (timerInterval.value !== null) {
                    clearInterval(timerInterval.value);
                }
                showTimeUpDialog.value = true;
            }
        }, 1000);
    }
}

function handleTimeUpOk(): void {
    showTimeUpDialog.value = false;
    // Auto-retry by calling retakeQuiz
    retakeQuiz();
}

function handleTryAgainLater(): void {
    showTimeUpDialog.value = false;
    // Redirect back to the course page
    router.visit(`/student/courses/${props.quiz.course.id}`);
}

// Removed finalizeAndReturn - students can always retake

function getQuestionScore(question: Question): { correct: boolean; selectedOption: QuestionOption | null } {
    const selectedIndex = getAnswerForQuestion(question.id);
    const selectedOption = selectedIndex !== null ? question.options[selectedIndex] : null;
    const correct = selectedOption?.is_correct ?? false;
    return { correct, selectedOption };
}

const totalScore = computed(() => {
    if (!props.quiz.questions || props.quiz.questions.length === 0) {
        return 0;
    }
    return props.quiz.questions.reduce((score, question) => {
        const { correct } = getQuestionScore(question);
        return score + (correct ? 1 : 0);
    }, 0);
});

const totalQuestions = computed(() => props.quiz.questions?.length || 0);

const percentage = computed(() => {
    if (props.submission) {
        return props.submission.percentage;
    }
    return totalQuestions.value > 0 ? Math.round((totalScore.value / totalQuestions.value) * 100) : 0;
});

const displayScore = computed(() => {
    if (props.submission) {
        return props.submission.score;
    }
    return totalScore.value;
});

const displayTotal = computed(() => {
    if (props.submission) {
        return props.submission.total_questions;
    }
    return totalQuestions.value;
});
</script>

<template>
    <AppLayout>
        <Head :title="quiz.title" />
        <div class="container mx-auto px-4 py-8 max-w-4xl">
            <!-- Header -->
            <div class="mb-6">
                <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">
                    Quiz
                </p>
                <h1 class="text-3xl font-bold text-slate-900">{{ quiz.title }}</h1>
                <p class="text-sm text-slate-600 mt-2">
                    Course: {{ quiz.course.title }} | Lesson: {{ quiz.lesson.title }}
                </p>
                <div v-if="quiz.description" class="mt-3 text-sm text-slate-600">
                    {{ quiz.description }}
                </div>
            </div>

            <!-- Timer -->
            <div v-if="timeRemaining !== null && !showResults" class="mb-6 rounded-lg border border-orange-200 bg-orange-50 p-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <Clock class="h-5 w-5 text-orange-600" />
                        <span class="font-semibold text-slate-900">Time Remaining:</span>
                    </div>
                    <span class="text-2xl font-bold text-orange-600">{{ formatTime(timeRemaining) }}</span>
                </div>
            </div>

            <!-- Results Summary -->
            <div v-if="showResults" class="mb-6 rounded-xl border border-gray-200 bg-white p-6">
                <div class="text-center">
                    <h2 class="text-2xl font-bold text-slate-900 mb-2">Quiz Results</h2>
                    <div class="text-5xl font-bold mb-2" :class="percentage >= 70 ? 'text-green-600' : 'text-red-600'">
                        {{ percentage }}%
                    </div>
                    <p class="text-slate-600">
                        You scored <strong>{{ displayScore }}</strong> out of <strong>{{ displayTotal }}</strong> questions
                    </p>
                    <div v-if="submission?.submitted_at" class="mt-2 text-sm text-slate-500">
                        Submitted on {{ submission.submitted_at }}
                    </div>
                </div>
                <div class="mt-6 flex justify-center gap-3">
                    <Button
                        v-if="!certificateDownloaded"
                        type="button"
                        variant="outline"
                        class="border-green-600 text-green-700 hover:bg-green-50"
                        @click="retakeQuiz"
                    >
                        Retake Quiz
                    </Button>
                    <Button
                        type="button"
                        class="bg-green-600 text-white hover:bg-green-700"
                        @click="router.visit(`/student/courses/${quiz.course.id}`)"
                    >
                        <ArrowLeft class="h-4 w-4 mr-2" />
                        Return to Course
                    </Button>
                </div>
            </div>

            <!-- Quiz Questions -->
            <div v-if="!quiz.questions || quiz.questions.length === 0" class="rounded-xl border border-gray-200 bg-white p-6 text-center text-gray-500">
                No questions available for this quiz.
            </div>
            <form v-else @submit.prevent="submitQuiz" class="space-y-6">
                <div
                    v-for="(question, questionIndex) in quiz.questions"
                    :key="question.id"
                    class="rounded-xl border border-gray-200 bg-white p-6"
                    :class="showResults ? (getQuestionScore(question).correct ? 'border-green-200 bg-green-50' : 'border-red-200 bg-red-50') : ''"
                >
                    <div class="mb-4">
                        <h3 class="text-lg font-semibold text-slate-900 mb-2">
                            Question {{ questionIndex + 1 }} {{ question.required ? '*' : '' }}
                        </h3>
                        <p class="text-slate-700">{{ question.text }}</p>
                    </div>

                    <div class="space-y-2">
                        <label
                            v-for="(option, optionIndex) in question.options"
                            :key="`q${question.id}-opt${optionIndex}`"
                            class="flex items-center gap-3 p-3 rounded-lg border cursor-pointer transition-colors"
                            :class="[
                                showResults
                                    ? option.is_correct
                                        ? 'border-green-500 bg-green-100'
                                        : getAnswerForQuestion(question.id) === optionIndex && !option.is_correct
                                          ? 'border-red-500 bg-red-100'
                                          : 'border-gray-200 bg-gray-50'
                                    : getAnswerForQuestion(question.id) === optionIndex
                                      ? 'border-green-500 bg-green-50'
                                      : 'border-gray-200 hover:border-green-300 hover:bg-green-50',
                            ]"
                        >
                            <input
                                type="radio"
                                :name="`question-${question.id}`"
                                :value="optionIndex"
                                :checked="getAnswerForQuestion(question.id) === optionIndex"
                                :disabled="showResults"
                                @change="setAnswerForQuestion(question.id, optionIndex)"
                                class="h-4 w-4 text-green-600 focus:ring-green-500"
                            />
                            <span class="flex-1 text-slate-700">{{ option.text }}</span>
                            <div v-if="showResults" class="flex items-center">
                                <CheckCircle
                                    v-if="option.is_correct"
                                    class="h-5 w-5 text-green-600"
                                />
                                <XCircle
                                    v-else-if="getAnswerForQuestion(question.id) === optionIndex && !option.is_correct"
                                    class="h-5 w-5 text-red-600"
                                />
                            </div>
                        </label>
                    </div>

                    <div v-if="showResults" class="mt-3 text-sm">
                        <span
                            class="font-medium"
                            :class="getQuestionScore(question).correct ? 'text-green-700' : 'text-red-700'"
                        >
                            {{ getQuestionScore(question).correct ? '✓ Correct' : '✗ Incorrect' }}
                        </span>
                    </div>
                </div>

                <div v-if="!showResults" class="flex justify-end gap-3">
                    <Button
                        type="button"
                        variant="outline"
                        class="border-gray-300 text-gray-700 hover:bg-gray-50"
                        @click="router.visit(`/student/courses/${quiz.course.id}`)"
                    >
                        Cancel
                    </Button>
                    <Button
                        type="submit"
                        class="bg-green-600 text-white hover:bg-green-700"
                        :disabled="!quiz.questions || quiz.questions.length === 0 || isSubmitting"
                    >
                        {{ isSubmitting ? 'Submitting...' : 'Submit Quiz' }}
                    </Button>
                </div>
            </form>
        </div>

        <!-- Time Up Dialog -->
        <Dialog :open="showTimeUpDialog" @update:open="showTimeUpDialog = $event">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle class="flex items-center gap-2 text-red-600">
                        <Clock class="h-5 w-5" />
                        Time is Over!
                    </DialogTitle>
                    <DialogDescription class="pt-2">
                        Your time has run out. What would you like to do?
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter class="gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        class="border-gray-300 text-gray-700 hover:bg-gray-50"
                        @click="handleTryAgainLater"
                    >
                        Try Again Later
                    </Button>
                    <Button
                        type="button"
                        class="bg-green-600 text-white hover:bg-green-700"
                        @click="handleTimeUpOk"
                    >
                        Retake Quiz
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>

