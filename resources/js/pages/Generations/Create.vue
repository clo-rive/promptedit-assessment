<script setup lang="ts">
import { onUnmounted, reactive, ref, watch } from 'vue';
import { Head } from '@inertiajs/vue3';
import GenerationController from '@/actions/App/Http/Controllers/GenerationController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Create Generation',
                href: GenerationController.index.url(),
            },
        ],
    },
});

interface GenerationFormData {
    prompt: string;
    size: string;
    quality: string;
    reference_images: string[];
}

const generationForm = reactive<GenerationFormData>({
    prompt: '',
    size: '1024x1024',
    quality: 'medium',
    reference_images: [''],
});

const formErrors = ref<Record<string, string>>({});
const processing = ref(false);

const props = defineProps<{
    pricing: Record<string, unknown>;
}>();

interface GenerationStatusResponse {
    uuid: string;
    status: string;
    image_url: string | null;
    error: Record<string, unknown> | string | null;
    completed_at: string | null;
    billed_amount_nanodollars: number | null;
}

const generationUuid = ref<string | null>(null);
const generationStatus = ref<string | null>(null);
const generatedImageUrl = ref<string | null>(null);
const billedAmountNanodollars = ref<number | null>(null);
const generationError = ref<string | null>(null);
const generationTimedOut = ref(false);
const duplicateDialogOpen = ref(false);
const duplicateGeneration = ref<{ created_at: string; status: string } | null>(null);
const checkingDuplicate = ref(false);
const polling = ref(false);
let pollingTimer: ReturnType<typeof setInterval> | null = null;
let generationTimeoutTimer: ReturnType<typeof setTimeout> | null = null;
const generationTimeoutMs = 60_000;

const sizes = [
    { value: '1024x1024', label: '1024 × 1024' },
    { value: '1536x1024', label: '1536 × 1024' },
    { value: '1024x1536', label: '1024 × 1536' },
];

const qualities = [
    { value: 'low', label: 'Low' },
    { value: 'medium', label: 'Medium' },
    { value: 'high', label: 'High' },
];

function csrfToken(): string | null {
    const cookie = document.cookie
        .split('; ')
        .find((value) => value.startsWith('XSRF-TOKEN='));

    return cookie ? decodeURIComponent(cookie.split('=').slice(1).join('=')) : null;
}

function stopPolling(): void {
    if (pollingTimer !== null) {
        clearInterval(pollingTimer);
        pollingTimer = null;
    }

    polling.value = false;
}

function stopGenerationTracking(): void {
    stopPolling();

    if (generationTimeoutTimer !== null) {
        clearTimeout(generationTimeoutTimer);
        generationTimeoutTimer = null;
    }
}

function errorMessage(error: GenerationStatusResponse['error']): string {
    if (typeof error === 'string') {
        return error;
    }

    if (error && typeof error.message === 'string') {
        return error.message;
    }

    return 'The image generation failed.';
}

function formatGenerationDate(date: string): string {
    return new Date(date).toLocaleString(undefined, {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
}

function formatBilledAmount(nanodollars: number): string {
    return new Intl.NumberFormat(undefined, {
        style: 'currency',
        currency: 'USD',
        minimumFractionDigits: 4,
        maximumFractionDigits: 4,
    }).format(nanodollars / 1_000_000_000);
}

function imageDimensions(size: string): { width: number; height: number } {
    const [width, height] = size.split('x').map(Number);

    return {
        width: width || 1024,
        height: height || 1024,
    };
}

async function pollGenerationStatus(): Promise<void> {
    if (!generationUuid.value) {
        return;
    }

    try {
        const response = await fetch(GenerationController.status.url(generationUuid.value), {
            headers: {
                Accept: 'application/json',
            },
            credentials: 'same-origin',
        });

        if (!response.ok) {
            throw new Error('Unable to retrieve generation status.');
        }

        const status = (await response.json()) as GenerationStatusResponse;
        generationStatus.value = status.status;
        generatedImageUrl.value = status.image_url;
        billedAmountNanodollars.value = status.billed_amount_nanodollars;

        if (status.status === 'succeeded') {
            stopGenerationTracking();
            return;
        }

        if (status.status === 'failed' || status.status === 'rejected') {
            generationError.value = errorMessage(status.error);
            stopGenerationTracking();
        }
    } catch (error) {
        generationError.value = error instanceof Error
            ? error.message
            : 'Unable to retrieve generation status.';
        stopGenerationTracking();
    }
}

function startPolling(): void {
    stopGenerationTracking();
    polling.value = true;
    void pollGenerationStatus();
    pollingTimer = setInterval(() => void pollGenerationStatus(), 2000);
    generationTimeoutTimer = setTimeout(() => {
        generationStatus.value = 'timeout';
        generationTimedOut.value = true;
        generationError.value = 'The generation is still running in the background. Check your history later for the result.';
        processing.value = false;
        stopGenerationTracking();
    }, generationTimeoutMs);
}

async function submitGeneration(): Promise<void> {
    formErrors.value = {};
    generationError.value = null;
    generationTimedOut.value = false;
    generationStatus.value = null;
    generatedImageUrl.value = null;
    billedAmountNanodollars.value = null;
    processing.value = true;

    const payload = {
        ...generationForm,
        reference_images: generationForm.reference_images
            .map((url) => url.trim())
            .filter((url) => url.length > 0),
    };

    try {
        const response = await fetch(GenerationController.store().url, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                ...(csrfToken() ? { 'X-XSRF-TOKEN': csrfToken() as string } : {}),
            },
            credentials: 'same-origin',
            body: JSON.stringify(payload),
        });

        const data = await response.json() as {
            uuid?: string;
            status?: string;
            errors?: Record<string, string>;
            message?: string;
        };

        if (!response.ok || !data.uuid) {
            if (data.errors) {
                formErrors.value = data.errors;
            }

            throw new Error(data.message ?? 'Unable to submit the generation.');
        }

        generationUuid.value = data.uuid;
        generationStatus.value = data.status ?? 'pending';
        startPolling();
    } catch (error) {
        if (!generationError.value) {
            generationError.value = error instanceof Error
                ? error.message
                : 'Unable to submit the generation.';
        }
    } finally {
        processing.value = false;
    }
}

async function createGeneration(): Promise<void> {
    if (processing.value || polling.value || checkingDuplicate.value) {
        return;
    }

    checkingDuplicate.value = true;
    formErrors.value = {};

    const payload = {
        ...generationForm,
        reference_images: generationForm.reference_images
            .map((url) => url.trim())
            .filter((url) => url.length > 0),
    };

    try {
        const response = await fetch(GenerationController.duplicate.url(), {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                ...(csrfToken() ? { 'X-XSRF-TOKEN': csrfToken() as string } : {}),
            },
            credentials: 'same-origin',
            body: JSON.stringify(payload),
        });

        const data = await response.json() as {
            exists?: boolean;
            generation?: { created_at: string; status: string } | null;
            message?: string;
        };

        if (!response.ok) {
            throw new Error(data.message ?? 'Unable to check for recent generations.');
        }

        if (data.exists && data.generation) {
            duplicateGeneration.value = data.generation;
            duplicateDialogOpen.value = true;

            return;
        }

        await submitGeneration();
    } catch (error) {
        generationError.value = error instanceof Error
            ? error.message
            : 'Unable to check for recent generations.';
    } finally {
        checkingDuplicate.value = false;
    }
}

async function confirmDuplicateGeneration(): Promise<void> {
    duplicateDialogOpen.value = false;
    duplicateGeneration.value = null;
    await submitGeneration();
}

onUnmounted(stopGenerationTracking);

function addReferenceImage(): void {
    if (generationForm.reference_images.length < 4) {
        generationForm.reference_images.push('');
    }
}

function removeReferenceImage(index: number): void {
    generationForm.reference_images.splice(index, 1);

    if (generationForm.reference_images.length === 0) {
        generationForm.reference_images.push('');
    }
}

const estimate = ref<{ estimate: number; min: number; max: number } | null>(null)
let timer: ReturnType<typeof setTimeout> | undefined

watch(
  () => [generationForm.prompt, generationForm.size, generationForm.quality, generationForm.reference_images.length],
  () => {
    clearTimeout(timer)
    timer = setTimeout(async () => {
      const params = new URLSearchParams({
        prompt_length: String([...generationForm.prompt].length),
        size: generationForm.size,
        quality: generationForm.quality,
        references: String(generationForm.reference_images.filter((url) => url.trim().length > 0).length),
      })
      const res = await fetch(`/generations/estimate?${params}`, { headers: { Accept: 'application/json' } })
      if (res.ok) estimate.value = await res.json()
    }, 300)
  },
  { immediate: true },
)
</script>

<template>
    <Head title="Create Generation" />

    <Heading
        title="Create Generation"
        description="Generate a new image using Pixelforge"
    />

    <form @submit.prevent="createGeneration">
        <div class="space-y-6 px-6">
            <div class="grid gap-2">
                <Label for="prompt">Prompt</Label>
                <textarea
                    id="prompt"
                    name="prompt"
                    class="mt-1 block w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-white file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                    rows="4"
                    v-model="generationForm.prompt"
                    required
                    placeholder="Describe the image you want to generate..."
                ></textarea>
                <InputError class="mt-2" :message="formErrors.prompt" />
            </div>

            <div class="grid grid-cols-2 gap-6">
                <div class="grid gap-2">
                    <Label for="size">Size</Label>
                    <select
                        id="size"
                        name="size"
                        class="mt-1 block w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-white file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                        v-model="generationForm.size"
                    >
                        <option
                            v-for="size in sizes"
                            :key="size.value"
                            :value="size.value"
                        >
                            {{ size.label }}
                        </option>
                    </select>
                </div>

                <div class="grid gap-2">
                    <Label for="quality">Quality</Label>
                    <select
                        id="quality"
                        name="quality"
                        class="mt-1 block w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-white file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                        v-model="generationForm.quality"
                    >
                        <option
                            v-for="quality in qualities"
                            :key="quality.value"
                            :value="quality.value"
                        >
                            {{ quality.label }}
                        </option>
                    </select>
                </div>
            </div>

            <div class="grid gap-2">
                <div class="flex items-center justify-between">
                    <Label>Reference images (optional)</Label>
                    <button
                        v-if="generationForm.reference_images.length < 4"
                        type="button"
                        class="text-sm text-primary hover:underline"
                        @click="addReferenceImage"
                    >
                        Add URL
                    </button>
                </div>
                <div
                    v-for="(url, index) in generationForm.reference_images"
                    :key="index"
                    class="flex gap-2"
                >
                    <input
                        v-model="generationForm.reference_images[index]"
                        type="url"
                        :name="`reference_images[${index}]`"
                        class="block w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-white placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                        placeholder="https://example.com/reference.png"
                    />
                    <button
                        v-if="generationForm.reference_images.length > 1"
                        type="button"
                        class="rounded-md border border-input px-3 text-sm hover:bg-accent"
                        @click="removeReferenceImage(index)"
                    >
                        Remove
                    </button>
                </div>
                <p class="text-xs text-muted-foreground">Up to 4 publicly accessible image URLs.</p>
                <InputError class="mt-1" :message="formErrors['reference_images.0']" />
            </div>

            <p v-if="estimate" class="text-xl">
                ≈ ${{ estimate.estimate }}
                <span class="text-xs text-muted-foreground">(between ${{ estimate.min }} and ${{ estimate.max }})</span>
            </p>

            <p
                v-if="generationStatus === 'succeeded' && billedAmountNanodollars !== null"
                class="text-xl font-medium text-green-600"
            >
                Final price: {{ formatBilledAmount(billedAmountNanodollars) }}
            </p>

            <p
                v-if="generationError"
                class="text-sm"
                :class="generationTimedOut ? 'text-muted-foreground' : 'text-destructive'"
            >
                {{ generationError }}
            </p>

            <Button type="submit" :disabled="processing || polling || checkingDuplicate" class="w-full" :class="processing || polling || checkingDuplicate ? 'hover:cursor-not-allowed' : 'hover:cursor-pointer'">
                {{ checkingDuplicate ? 'Checking recent generations…' : polling ? 'Generating…' : 'Create Generation' }}
            </Button>
        </div>
    </form>

    <div
        v-if="generationStatus === 'succeeded' && generatedImageUrl"
        class="mt-6 overflow-auto px-6"
    >
        <img
            :src="generatedImageUrl"
            alt="Generated image"
            :style="{
                width: `${imageDimensions(generationForm.size).width}px`,
                height: `${imageDimensions(generationForm.size).height}px`,
            }"
            class="max-w-none rounded-md object-contain"
        />
        <a
            :href="generatedImageUrl"
            target="_blank"
            rel="noopener noreferrer"
            class="mt-3 inline-flex text-primary hover:underline"
        >
            Open image in a new tab
        </a>
    </div>

    <Dialog v-model:open="duplicateDialogOpen">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>Generate this image again?</DialogTitle>
                <DialogDescription>
                    You generated the same image on
                    {{ duplicateGeneration ? formatGenerationDate(duplicateGeneration.created_at) : '' }}.
                    Are you sure you want to proceed and pay again?
                </DialogDescription>
            </DialogHeader>
            <DialogFooter class="gap-2">
                <DialogClose as-child>
                    <Button variant="secondary" @click="duplicateGeneration = null">Cancel</Button>
                </DialogClose>
                <Button @click="confirmDuplicateGeneration">Generate and pay again</Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
