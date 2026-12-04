//1. Select form elemetns from HTML using thier unique IDs.
// document.getElementById('id_name'): Grabs HTML elements so JavaScript can read what the user types or update what is displated on screen
const form = document.getElementById('registrationForm');
const fullname = document.getElementById('fullname');
const email = document.getElementById('email');
const password = document.getElementById('password');
const confirmPassword = document.getElementById('confirmPassword');
const message = document.getElementById('message');

    //2. Listen for the 'submit' event when the user clicks the Register button
    //addEventListener('submit',.....): Tells browser to monitor the form and run custom function every time the user clicks "Register" or hits Enter
    form.addEventListener('submit', function(event) {

        //Clear previous feedback messages
        
        if (message) {
        message.textContent = '';
        message.className = 'message';
        }
        

        //3. Validation Rule 1: Check if password length is at least 8 characters
        if (password.value.length < 8) {
            event.preventDefault(); // Stop form submission to Laravel
            showMessage('Password must be at least 8 characters long.', 'error');
            return; // Stop function execution
        }

        //4. Validation Rule 2: Check if Password and Confirm Password match
        // value property: Reads the exact string typed into an <input> fields (e.g)., password.value).
        if (password.value !== confirmPassword.value) {
            event.preventDefault(); // Stop form submission to Laravel
            showMessage('Passwords do not match. Please try again.', 'error');
            return; //Stop function execution
        }

        //5. Success State: Display success message if all checks pass
        showMessage(`Success! Welcome aboard, ${fullname.value.trim()}!`, 'success');
        // Reset all form input fields back to blank
        form.reset();

    });

    //If both checks pass, do NOT call event,preventDefault()!
    //Helper Function: Formats and displays feedback messages in HTML
    function showMessage(text, type) {
       if (message) {
        message.textContent = text;
        //Applies CSS class (.success or .error) defined in Register_Form.css
        //class Manipulation (classList.add): Dynamically applies .success (green text) or .error (red text) CSS rules to the message area based on validation results.
        message.classList.add(type);
       }
    }
