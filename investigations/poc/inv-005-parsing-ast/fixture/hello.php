<?php
function greet(string $name): string {
    return "Hello, $name!";
}

class Greeter {
    public function run(): string {
        return greet("world");
    }
}
