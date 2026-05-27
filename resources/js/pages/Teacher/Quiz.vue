<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import {
    ClipboardList,
    Plus,
    Trash2,
    X,
    Save,
} from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import InputError from '@/components/InputError.vue';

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
    is_published: boolean;
    lesson: {
        id: number;
        title: string;
    };
    course: {
        id: number;
        title: string;
        status?: string;
    };
    created_at?: string;
}

interface Submission {
    id: number;
    student: {
        id: number;
        name: string;
        email: string;
    };
    score: number;
    total_questions: number;
    percentage: number;
    time_taken: number | null;
    submitted_at?: string;
}

interface Props {
    quiz: QuizData;
    submissions?: Submission[];
}

const props = defineProps<Props>();

const page = usePage();
const user = computed(() => page.props.auth?.user);
const isTeacher = computed(() => user.value?.role === 'teacher');
const isCourseFinished = computed(() => props.quiz.course?.status === 'finished');

const quizForm = useForm({
    title: props.quiz.title,
    description: props.quiz.description || '',
    questions: props.quiz.questions.map((q, qIndex) => ({
        ...q,
        id: qIndex + 1,
        options: q.options.map((opt, oIndex) => ({
            ...opt,
            id: oIndex + 1,
        })),
    })),
    time_limit: props.quiz.time_limit,
});

let questionIdCounter = props.quiz.questions.length + 1;
let optionIdCounter = Math.max(...props.quiz.questions.flatMap(q => q.options.map(o => o.id || 0))) + 1;

function addQuestion(): void {
    if (isCourseFinished.value) {
        return;
    }
    quizForm.questions.push({
        id: questionIdCounter++,
        text: '',
        type: 'multiple_choice',
        required: false,
        options: [
            { id: optionIdCounter++, text: '', is_correct: false },
            { id: optionIdCounter++, text: '', is_correct: false },
        ],
    });
}

function removeQuestion(index: number): void {
    quizForm.questions.splice(index, 1);
}

function addOption(questionIndex: number): void {
    quizForm.questions[questionIndex].options.push({
        id: optionIdCounter++,
        text: '',
        is_correct: false,
    });
}

function removeOption(questionIndex: number, optionIndex: number): void {
    quizForm.questions[questionIndex].options.splice(optionIndex, 1);
}

function submitQuiz(): void {
    if (isCourseFinished.value) {
        return;
    }
    quizForm.put(`/teacher/quizzes/${props.quiz.id}`, {
        onSuccess: () => {
            router.reload();
        },
    });
}

function cancelEdit(): void {
    router.visit('/teacher/courses');
}

const timeLimitInput = computed({
    get: (): string => {
        return quizForm.time_limit?.toString() || '';
    },
    set: (value: string): void => {
        quizForm.time_limit = value === '' ? null : Number(value);
    },
});
</script>

<template>
    <AppLayout>
        <Head title="Quiz" />
        <div class="container mx-auto px-4 py-8 max-w-5xl">
            <div class="mb-6">
                <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">
                    QUIZ
                </p>
                <h1 class="text-3xl font-bold text-slate-900">{{ quiz.title }}</h1>
                <p class="text-sm text-slate-600 mt-2">
                    Course: {{ quiz.course.title }} | Lesson: {{ quiz.lesson.title }}
                </p>
            </div>

            <form @submit.prevent="submitQuiz" class="space-y-6">
                <div class="bg-white rounded-xl border border-gray-200 p-6">
                    <div class="mb-4">
                        <Label class="text-sm font-semibold text-slate-700">Quiz Title *</Label>
                        <Input
                            v-model="quizForm.title"
                            :disabled="!isTeacher || isCourseFinished"
                            :class="isCourseFinished ? 'mt-2 border-gray-200 bg-gray-50 text-gray-400 cursor-not-allowed' : 'mt-2 border-green-200 focus:border-green-500'"
                        />
                        <InputError :message="quizForm.errors.title" />
                    </div>

                    <div class="mb-4">
                        <Label class="text-sm font-semibold text-slate-700">Description</Label>
                        <textarea
                            v-model="quizForm.description"
                            :disabled="!isTeacher || isCourseFinished"
                            placeholder="Enter quiz description (optional)"
                            rows="3"
                            :class="isCourseFinished ? 'mt-2 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-400 cursor-not-allowed' : 'mt-2 w-full rounded-lg border border-green-200 bg-white px-3 py-2 text-sm text-slate-700 focus:border-green-500 focus:outline-none focus:ring-1 focus:ring-green-500 disabled:bg-slate-50 disabled:text-slate-500'"
                        ></textarea>
                        <InputError :message="quizForm.errors.description" />
                    </div>

                    <div class="mb-4">
                        <Label class="text-sm font-semibold text-slate-700">Time Limit (minutes)</Label>
                        <Input
                            v-model="timeLimitInput"
                            type="number"
                            min="1"
                            :disabled="!isTeacher || isCourseFinished"
                            placeholder="Enter time limit in minutes (optional)"
                            :class="isCourseFinished ? 'mt-2 border-gray-200 bg-gray-50 text-gray-400 cursor-not-allowed' : 'mt-2 border-green-200 focus:border-green-500'"
                        />
                        <p class="text-xs text-slate-500 mt-1">Leave empty for no time limit</p>
                        <InputError :message="quizForm.errors.time_limit" />
                    </div>

                    <!-- Questions Section -->
                    <div class="space-y-4">
                        <div class="flex items-center justify-between">
                            <Label class="text-sm font-semibold text-slate-700">Questions</Label>
                            <Button
                                v-if="isTeacher && !isCourseFinished"
                                type="button"
                                variant="outline"
                                size="sm"
                                class="border-green-500 text-green-700 hover:bg-green-50"
                                @click="addQuestion"
                            >
                                <Plus class="h-3 w-3 mr-1" />
                                Add Question
                            </Button>
                        </div>

                        <div
                            v-for="(question, questionIndex) in quizForm.questions"
                            :key="question.id"
                            class="rounded-lg border border-gray-200 bg-gray-50 p-4 space-y-3"
                        >
                            <div class="flex items-start gap-2">
                                <Input
                                    v-model="question.text"
                                    :disabled="!isTeacher || isCourseFinished"
                                    :placeholder="`Question ${questionIndex + 1} text`"
                                    :class="isCourseFinished ? 'flex-1 border-gray-200 bg-gray-50 text-gray-400 cursor-not-allowed' : 'flex-1 border-green-200 focus:border-green-500'"
                                />
                                <button
                                    v-if="isTeacher && !isCourseFinished"
                                    type="button"
                                    class="text-red-500 hover:text-red-700 p-1"
                                    @click="removeQuestion(questionIndex)"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </button>
                            </div>

                            <div class="flex items-center gap-3">
                                <span class="text-xs font-medium text-green-700 bg-green-50 px-2 py-1 rounded">
                                    Multiple choice
                                </span>
                            </div>

                            <div class="space-y-2">
                                <div
                                    v-for="(option, optionIndex) in question.options"
                                    :key="option.id"
                                    class="flex items-center gap-2"
                                >
                                    <input
                                        type="radio"
                                        :name="`question-${question.id}`"
                                        :checked="option.is_correct"
                                        :disabled="!isTeacher || isCourseFinished"
                                        @change="question.options.forEach((o, i) => o.is_correct = i === optionIndex)"
                                        class="h-4 w-4 text-green-600 focus:ring-green-500"
                                    />
                                    <Input
                                        v-model="option.text"
                                        :disabled="!isTeacher || isCourseFinished"
                                        placeholder="Option text"
                                        :class="isCourseFinished ? 'flex-1 border-gray-200 bg-gray-50 text-gray-400 cursor-not-allowed' : 'flex-1 border-green-200 focus:border-green-500'"
                                    />
                                    <button
                                        v-if="isTeacher && !isCourseFinished"
                                        type="button"
                                        class="text-red-500 hover:text-red-700 p-1"
                                        @click="removeOption(questionIndex, optionIndex)"
                                    >
                                        <Trash2 class="h-4 w-4" />
                                    </button>
                                </div>
                                <Button
                                    v-if="isTeacher && !isCourseFinished"
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    class="border-green-500 text-green-700 hover:bg-green-50 text-xs"
                                    @click="addOption(questionIndex)"
                                >
                                    <Plus class="h-3 w-3 mr-1" />
                                    Add option
                                </Button>
                            </div>
                        </div>
                    </div>

                    <InputError :message="quizForm.errors.questions" />

                    <div v-if="isTeacher" class="mt-6 flex justify-end gap-3">
                        <div v-if="isCourseFinished" class="flex-1 rounded-lg border border-yellow-200 bg-yellow-50 p-3">
                            <p class="text-sm text-yellow-800">This course is finished. Quiz editing is disabled.</p>
                        </div>
                        <template v-else>
                            <Button
                                type="button"
                                variant="outline"
                                class="border-slate-300 text-slate-700 hover:bg-slate-50"
                                @click="cancelEdit"
                                :disabled="quizForm.processing"
                            >
                                Cancel
                            </Button>
                            <Button
                                type="submit"
                                class="bg-green-600 text-white hover:bg-green-700"
                                :disabled="quizForm.processing"
                            >
                            <Save class="h-4 w-4 mr-2" />
                            {{ quizForm.processing ? 'Saving...' : 'Save Changes' }}
                        </Button>
                        </template>
                    </div>
                </div>
            </form>

            <!-- Student Submissions Section -->
            <div v-if="submissions && submissions.length > 0" class="mt-8 bg-white rounded-xl border border-gray-200 p-6">
                <h3 class="text-lg font-semibold text-slate-900 mb-4">Student Submissions</h3>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-gray-200">
                                <th class="text-left py-3 px-4 text-sm font-semibold text-slate-700">Student</th>
                                <th class="text-left py-3 px-4 text-sm font-semibold text-slate-700">Score</th>
                                <th class="text-left py-3 px-4 text-sm font-semibold text-slate-700">Percentage</th>
                                <th class="text-left py-3 px-4 text-sm font-semibold text-slate-700">Time Taken</th>
                                <th class="text-left py-3 px-4 text-sm font-semibold text-slate-700">Submitted At</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="submission in submissions"
                                :key="submission.id"
                                class="border-b border-gray-100 hover:bg-gray-50"
                            >
                                <td class="py-3 px-4">
                                    <div>
                                        <p class="font-medium text-slate-900">{{ submission.student.name }}</p>
                                        <p class="text-xs text-slate-500">{{ submission.student.email }}</p>
                                    </div>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="font-semibold text-slate-900">
                                        {{ submission.score }}/{{ submission.total_questions }}
                                    </span>
                                </td>
                                <td class="py-3 px-4">
                                    <span
                                        class="font-semibold"
                                        :class="submission.percentage >= 70 ? 'text-green-600' : 'text-red-600'"
                                    >
                                        {{ submission.percentage }}%
                                    </span>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="text-sm text-slate-600">
                                        {{ submission.time_taken ? `${Math.floor(submission.time_taken / 60)}:${String(submission.time_taken % 60).padStart(2, '0')}` : 'N/A' }}
                                    </span>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="text-sm text-slate-600">
                                        {{ submission.submitted_at || 'N/A' }}
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div v-else-if="submissions && submissions.length === 0" class="mt-8 bg-white rounded-xl border border-gray-200 p-6 text-center text-slate-500">
                <ClipboardList class="h-12 w-12 mx-auto mb-4 text-slate-300" />
                <p>No student submissions yet.</p>
            </div>
        </div>
    </AppLayout>
</template>

