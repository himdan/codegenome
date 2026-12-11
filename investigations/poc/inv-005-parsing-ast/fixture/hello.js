export function greet(name) {
  return `Hello, ${name}!`;
}

export class Greeter {
  run() {
    return greet("world");
  }
}
