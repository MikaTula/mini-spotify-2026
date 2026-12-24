import { AbstractControl, ValidationErrors, ValidatorFn, Validators } from '@angular/forms';
import { ErrorStateMatcher } from '@angular/material/core';

/**
 * Валидаторы форм, повторяющие правила бэкенда.
 *
 * Оригинал — api-server/src/Http/Request.php и api-server/src/Http/Validators/*.
 * Названия ошибок и тексты совпадают с ответами сервера (400 { "name": "Field is required" }),
 * поэтому пользователь видит одинаковое сообщение и до отправки, и если его всё же отклонил сервер.
 *
 * Правила бэкенда:
 *   required — поле обязательно;
 *   email    — FILTER_VALIDATE_EMAIL;
 *   int      — целое число (is_numeric + int == float);
 *   ids      — список целых id (через запятую или массивом);
 *   min:N    — strlen >= N;
 *   max:N    — strlen <= N.
 *
 * Важно: PHP-шный strlen считает БАЙТЫ, а не символы. Кириллица в UTF-8 занимает 2 байта,
 * поэтому max:20 для названия альбома — это 10 кириллических букв или 20 латинских.
 * Считаем длину так же, через TextEncoder.
 */

/** Длина строки в байтах UTF-8 (аналог strlen в PHP). */
export function byteLength(value: string): number {
  return new TextEncoder().encode(value).length;
}

/** Целое число по правилам IntValidator: "1", "1.0", "1e2" — можно, "1.5" и "abc" — нельзя. */
function isIntLike(value: unknown): boolean {
  if (value === null || value === undefined) {
    return false;
  }
  const text = String(value).trim();
  if (text === '') {
    return false;
  }
  // Десятичная/экспоненциальная запись числа; отсекает "0x10", "Infinity", "12abc".
  if (!/^[+-]?(\d+(\.\d*)?|\.\d+)([eE][+-]?\d+)?$/.test(text)) {
    return false;
  }
  return Number.isInteger(Number(text));
}

/** Целое число (правило 'int' из Request.php). Пустое значение пропускаем — за него отвечает required. */
const intValidator: ValidatorFn = (control: AbstractControl): ValidationErrors | null => {
  const value = control.value;
  if (value === null || value === undefined || value === '') {
    return null;
  }
  return isIntLike(value) ? null : { int: true };
};

/** Список целых id (правило 'ids'): массив чисел из mat-select или строка "1,3". */
const idsValidator: ValidatorFn = (control: AbstractControl): ValidationErrors | null => {
  const value = control.value;
  if (
    value === null ||
    value === undefined ||
    value === '' ||
    (Array.isArray(value) && value.length === 0)
  ) {
    return null;
  }
  const parts = Array.isArray(value) ? value : String(value).split(',');
  return parts.every((part) => isIntLike(part)) ? null : { ids: true };
};

/**
 * Проверка имени: не пустое и не длиннее max байт.
 * Считаем значение ПОСЛЕ trim(), потому что именно обрезанную строку отправляет форма:
 * иначе имя из одних пробелов прошло бы required и ушло на сервер пустой строкой.
 * Возвращает те же ключи ошибок, что required/max, поэтому подходит controlError().
 */
function name(max: number): ValidatorFn {
  return (control: AbstractControl): ValidationErrors | null => {
    const text = String(control.value ?? '').trim();
    if (text === '') {
      return { required: true };
    }
    return byteLength(text) <= max ? null : { max: { max } };
  };
}

/** Длина в байтах не меньше N (правило 'min:N'). */
function minBytes(limit: number): ValidatorFn {
  return (control: AbstractControl): ValidationErrors | null => {
    const value = control.value;
    if (value === null || value === undefined) {
      return null;
    }
    return byteLength(String(value)) >= limit ? null : { min: { min: limit } };
  };
}

/** Длина в байтах не больше N (правило 'max:N'). */
function maxBytes(limit: number): ValidatorFn {
  return (control: AbstractControl): ValidationErrors | null => {
    const value = control.value;
    if (value === null || value === undefined) {
      return null;
    }
    return byteLength(String(value)) <= limit ? null : { max: { max: limit } };
  };
}

/**
 * Набор валидаторов с теми же именами, что правила сервера.
 * Использование: name: ['', [validators.required, validators.max(20)]]
 * Для имён, которые форма обрезает через trim(), используйте validators.name(N).
 */
export const validators = {
  required: Validators.required,
  email: Validators.email,
  int: intValidator,
  ids: idsValidator,
  min: minBytes,
  max: maxBytes,
  name: name,
};

/**
 * Текст ошибки по control.errors — дословно как в Request.php.
 * Порядок проверки повторяет порядок правил в запросах сервера:
 * required -> email -> min -> max -> int -> ids.
 */
export function controlError(control: AbstractControl): string | null {
  const errors = control.errors;
  if (!errors) {
    return null;
  }
  if (errors['required']) {
    return 'Field is required';
  }
  if (errors['email']) {
    return 'Field must be email';
  }
  if (errors['min']) {
    return `Field length must be at least ${errors['min'].min}`;
  }
  if (errors['max']) {
    return `Field length must be no more than ${errors['max'].max}`;
  }
  if (errors['int']) {
    return 'Field must be int';
  }
  if (errors['ids']) {
    return 'Field must be ids';
  }
  return null;
}

/**
 * ErrorStateMatcher для полей формы: показывает ошибку (и <mat-error>), если
 *  - контрол невалиден и пользователь его трогал/менял (обычное поведение Material), ИЛИ
 *  - сервер вернул ошибку по этому полю в fieldErrors (ответ 400).
 * Без этого <mat-error> с серверным текстом не отобразился бы, когда клиентский валидатор молчит.
 *
 * Возвращает функцию matcherFor(field), которую можно вызвать прямо в шаблоне:
 *   <mat-form-field [errorStateMatcher]="matcherFor('name')">
 */
export function createServerErrorMatcher(
  fieldErrors: () => Record<string, string>,
): (field: string) => ErrorStateMatcher {
  const cache = new Map<string, ErrorStateMatcher>();

  return (field: string): ErrorStateMatcher => {
    let matcher = cache.get(field);
    if (!matcher) {
      matcher = {
        isErrorState: (control) =>
          !!control &&
          ((control.invalid && (control.dirty || control.touched)) || !!fieldErrors()[field]),
      };
      cache.set(field, matcher);
    }
    return matcher;
  };
}
